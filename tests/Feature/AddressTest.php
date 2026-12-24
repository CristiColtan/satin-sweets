<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\TestUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    // migrările folosesc SQL specific PostgreSQL, iar RefreshDatabase golește baza
    protected function beforeRefreshingDatabase()
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql' || !str_contains($connection->getDatabaseName(), 'test')) {
            $this->markTestSkipped('Necesită o bază PostgreSQL separată, cu „test” în nume.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('countries')->insertOrIgnore(['code' => 'RO', 'name' => 'România', 'states' => '[]']);
    }

    private function user(string $email = 'client@example.com', ?string $phone = '0711111111'): User
    {
        $user = User::create([
            'first_name' => 'Client',
            'last_name' => 'Test',
            'email' => $email,
            'password' => 'parola-test',
        ]);

        if ($phone) {
            Customer::create(['user_id' => $user->id, 'phone_number' => $phone, 'status' => 'active']);
        }

        return $user;
    }

    private function address(array $overrides = []): array
    {
        return [
            'email' => 'client@example.com',
            'first_name' => 'Client',
            'last_name' => 'Test',
            'phone_number' => '0711111111',
            'state' => 'Gorj',
            'city' => 'Târgu Jiu',
            'zipcode' => '210001',
            'address' => 'Str. Test 1',
            ...$overrides,
        ];
    }

    public function test_crud_keeps_exactly_one_default(): void
    {
        $this->actingAs($this->user(), 'sanctum');

        $first = $this->postJson('/api/addresses', $this->address())
            ->assertCreated()->assertJsonPath('is_default', true)->json('id');
        $second = $this->postJson('/api/addresses', $this->address(['address' => 'Str. Test 2']))
            ->assertCreated()->assertJsonPath('is_default', false)->json('id');

        $this->putJson("/api/addresses/$second", $this->address(['address' => str_repeat('a', 255), 'is_default' => true]))
            ->assertOk()->assertJsonPath('is_default', true);
        $this->assertFalse(CustomerAddress::find($first)->is_default);

        // singura adresă implicită nu poate fi debifată
        $this->putJson("/api/addresses/$second", $this->address(['is_default' => false]))
            ->assertOk()->assertJsonPath('is_default', true);

        $this->deleteJson("/api/addresses/$second")->assertNoContent();
        $this->getJson('/api/addresses')->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.id', $first)->assertJsonPath('0.is_default', true);
    }

    public function test_addresses_are_private(): void
    {
        $owner = $this->user();
        $address = $owner->customer->saveShippingAddress($this->address());

        $this->getJson('/api/addresses')->assertUnauthorized();

        $this->actingAs($this->user('altul@example.com', '0722222222'), 'sanctum');
        $this->getJson('/api/addresses')->assertOk()->assertJsonCount(0);
        $this->putJson("/api/addresses/{$address->id}", $this->address())->assertNotFound();
        $this->deleteJson("/api/addresses/{$address->id}")->assertNotFound();

        $this->assertModelExists($address);
        $this->assertTrue($address->customer->is($owner->customer));
    }

    public function test_validation_messages(): void
    {
        $this->actingAs($this->user(), 'sanctum')
            ->postJson('/api/addresses', $this->address(['address' => str_repeat('a', 256), 'email' => 'x', 'city' => '']))
            ->assertStatus(422)
            ->assertJsonPath('errors.address.0', 'Poți introduce cel mult 255 caractere.')
            ->assertJsonPath('errors.email.0', 'Adresa de e-mail nu este validă.')
            ->assertJsonPath('errors.city.0', 'Acest câmp este obligatoriu.');
    }

    private function checkout(array $overrides = [])
    {
        $product = Product::first() ?? Product::forceCreate([
            'title' => 'Buchet test',
            'slug' => 'buchet-test',
            'price' => 100,
            'published' => true,
        ]);
        $date = now()->addDays(5);
        while ($date->isWeekend()) $date->addDay();

        return $this->postJson('/api/checkout', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'delivery_date' => $date->toDateString(),
            'payment_method' => 'card',
            'expected_total' => 125,
            'needs_invoice' => false,
            'shipping' => $this->address(),
            ...$overrides,
        ]);
    }

    public function test_checkout_saves_address_only_when_asked_and_without_duplicates(): void
    {
        $user = $this->user();
        $this->actingAs($user, 'sanctum');

        $this->checkout()->assertCreated()->assertJsonPath('address_saved', false);
        $this->assertSame(0, CustomerAddress::count());

        $orderId = $this->checkout(['save_address' => true])->assertCreated()
            ->assertJsonPath('address_saved', true)->json('order_id');
        $this->checkout(['save_address' => true])->assertCreated();
        $this->assertSame(1, CustomerAddress::count());

        // comanda își păstrează adresa și după ștergerea din profil
        $user->customer->deleteShippingAddress(CustomerAddress::first());
        $this->assertSame('Str. Test 1', Order::find($orderId)->details->address);
    }

    public function test_checkout_accepts_long_address_and_reports_errors(): void
    {
        $this->actingAs($this->user(), 'sanctum');

        $this->checkout(['shipping' => $this->address(['address' => str_repeat('a', 255)])])->assertCreated();
        $this->checkout(['shipping' => $this->address(['address' => str_repeat('a', 256)])])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['shipping.address' => 'Poți introduce cel mult 255 caractere.']);
    }

    public function test_user_without_customer_can_order_and_set_phone(): void
    {
        $user = $this->user('vechi@example.com', null);
        $this->actingAs($user, 'sanctum');

        $this->checkout(['save_address' => true])->assertCreated()->assertJsonPath('address_saved', false);
        $this->postJson('/api/addresses', $this->address())->assertStatus(422);

        $this->patchJson('/api/user', ['phone_number' => '0733333333'])->assertOk()
            ->assertJsonPath('user.phone_number', '0733333333');
        $this->patchJson('/api/user', ['phone_number' => '0744444444'])->assertOk();
        $this->assertDatabaseHas('customers', ['user_id' => $user->id, 'phone_number' => '0744444444', 'status' => 'active']);

        $this->actingAs($user->fresh(), 'sanctum')->postJson('/api/addresses', $this->address())->assertCreated();
    }

    public function test_seeders_create_customers(): void
    {
        $this->seed([AdminUserSeeder::class, TestUserSeeder::class]);

        $this->assertSame(2, User::has('customer')->count());
    }
}
