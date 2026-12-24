<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmation;
use App\Models\Addon;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class CartPricingTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;
    private Category $category;

    // migrările folosesc SQL specific PostgreSQL, iar RefreshDatabase golește baza

    public function test_changed_price_blocks_order_until_client_accepts_new_total(): void
    {
        $this->quote($this->items())->assertOk()->assertJsonPath('total', 125);

        $this->product->update(['price' => 120]);

        $this->checkout($this->items(), 125)->assertStatus(409)
            ->assertJsonPath('quote.total', 145)->assertJsonPath('quote.items.0.unit_price', 120);
        $this->assertSame(0, Order::count());

        $this->checkout($this->items(), 145)->assertCreated();
        $this->assertSame('145.00', number_format(Order::first()->total_price, 2, '.', ''));

        // comanda își păstrează prețul
        $this->product->update(['price' => 200]);
        $this->assertEquals(120, Order::first()->items->first()->unit_price);
    }

    private function quote(array $items, ?string $coupon = null)
    {
        return $this->postJson('/api/cart/quote', ['items' => $items, 'coupon_code' => $coupon]);
    }

    private function items(int $quantity = 1, array $addons = []): array
    {
        return [['product_id' => $this->product->id, 'quantity' => $quantity, 'addons' => $addons]];
    }

    private function checkout(array $items, $total, ?string $coupon = null)
    {
        $user = User::first() ?? User::create([
            'first_name' => 'Client', 'last_name' => 'Test', 'email' => 'client@example.com', 'password' => 'parola-test',
        ]);
        $date = now()->addDays(5);
        while ($date->isWeekend()) $date->addDay();

        return $this->actingAs($user, 'sanctum')->postJson('/api/checkout', [
            'items' => $items,
            'coupon_code' => $coupon,
            'expected_total' => $total,
            'delivery_date' => $date->toDateString(),
            'payment_method' => 'card',
            'needs_invoice' => false,
            'shipping' => [
                'email' => 'client@example.com', 'first_name' => 'Client', 'last_name' => 'Test', 'phone_number' => '0711111111',
                'state' => 'Gorj', 'city' => 'Târgu Jiu', 'zipcode' => '210001', 'address' => 'Str. Test 1',
            ],
        ]);
    }

    public function test_addons_use_their_real_price(): void
    {
        $glitter = $this->addon(['type' => 'glitters', 'price' => 4.55, 'hex_code' => '#ffffff']);
        $this->addon(['sub_type' => 'ribbon', 'price' => 10]);
        $this->addon(['sub_type' => 'led', 'price' => 10.10]);
        $this->addon(['sub_type' => 'photo', 'price' => 12]);

        $this->getJson('/api/accessory-prices')->assertOk()->assertJson(['ribbon' => '10.00', 'led' => '10.10', 'photo' => '12.00']);

        $items = $this->items(2, [
            'glitterId' => $glitter->id, 'glitterColor' => '#ffffff', 'ribbonText' => 'La mulți ani', 'led' => true,
            'photoSelected' => true, 'photoUrls' => ['/a.jpg', '/b.jpg'],
        ]);

        // 100 + 4,55 + 10 + 10,10 + 2 x 12
        $this->quote($items)->assertOk()->assertJsonPath('items.0.unit_price', 148.65)->assertJsonPath('total', 322.3);

        $this->checkout($items, 322.3)->assertCreated();
        $item = Order::first()->items->first();
        $this->assertCount(5, $item->addons);
        $this->assertEquals(297.30, $item->total_price);
        $this->assertSame('La mulți ani', $item->addons->firstWhere('value.key', 'ribbon')->value['text']);
    }

    private function addon(array $attributes): Addon
    {
        $addon = Addon::forceCreate(['name' => 'Accesoriu', 'type' => 'b_accessories', 'is_active' => true, ...$attributes]);
        $addon->categories()->attach($this->category);

        return $addon;
    }

    public function test_transport_is_free_from_300(): void
    {
        $this->quote($this->items(3))->assertJsonPath('transport', 0)->assertJsonPath('total', 300);
        $this->quote($this->items(2))->assertJsonPath('transport', 25)->assertJsonPath('until_free_transport', 100);
    }

    public function test_unavailable_items_cannot_be_ordered(): void
    {
        $this->quote([['product_id' => 999999, 'quantity' => 1]])->assertOk()
            ->assertJsonPath('items.0.unavailable', 'Produsul nu mai este disponibil.');

        $led = $this->addon(['sub_type' => 'led', 'price' => 10]);
        $led->update(['is_active' => false]);
        $this->checkout($this->items(1, ['led' => true]), 125)->assertStatus(409);

        $this->product->update(['published' => false]);
        $this->checkout($this->items(), 125)->assertStatus(409)
            ->assertJsonPath('quote.items.0.unavailable', 'Produsul nu mai este disponibil.');

        $this->assertSame(0, Order::count());
    }

    public function test_unpublished_products_are_visible_only_to_admin(): void
    {
        $hidden = Product::forceCreate(['title' => 'Ascuns', 'slug' => 'ascuns', 'price' => 50, 'published' => false]);
        $hidden->categories()->attach($this->category);
        $client = User::create(['first_name' => 'Client', 'last_name' => 'Test', 'email' => 'client@example.com', 'password' => 'parola-test']);
        $client->favorites()->attach([$hidden->id, $this->product->id]);

        foreach (['', "?category_id={$this->category->id}", "?top_category_id={$this->category->id}"] as $query) {
            $this->getJson("/api/products$query")->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $this->product->id);
        }
        $this->getJson('/api/product/ascuns')->assertNotFound();
        $this->getJson('/api/products/ascuns')->assertNotFound();
        $this->getJson("/api/products/{$hidden->id}")->assertNotFound();
        $this->getJson("/api/products/{$this->product->id}")->assertOk();
        $this->getJson('/api/products/buchet-test')->assertOk();
        $this->getJson('/api/admin/products')->assertUnauthorized();

        $this->actingAs($client, 'sanctum');
        $this->getJson('/api/favorites')->assertOk()->assertJsonPath('ids', [$this->product->id]);
        $this->getJson('/api/admin/products')->assertForbidden();
        $this->getJson('/api/product/ascuns')->assertNotFound();
        $this->getJson("/api/admin/products/{$hidden->id}")->assertForbidden();

        $admin = User::create(['first_name' => 'Admin', 'last_name' => 'Test', 'email' => 'admin@example.com', 'password' => 'parola-test', 'is_admin' => true]);
        $this->actingAs($admin, 'sanctum');
        $this->getJson('/api/products')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/admin/products')->assertOk()->assertJsonPath('total', 2);
        $this->getJson('/api/product/ascuns')->assertOk()->assertJsonPath('data.published', false);
        $this->getJson("/api/admin/products/{$hidden->id}")->assertOk()->assertJsonPath('data.published', false);
    }

    public function test_confirmation_email_is_queued_only_for_created_orders(): void
    {
        Mail::fake();
        $this->addon(['sub_type' => 'ribbon', 'name' => 'Panglică', 'price' => 10]);
        $items = $this->items(1, ['ribbonText' => '<b>La mulți ani</b>']);

        $this->checkout($items, 1)->assertStatus(409);
        Mail::assertNothingQueued();

        $this->checkout($items, 135)->assertCreated();
        Mail::assertQueued(OrderConfirmation::class, 1);

        // produsul șters rămâne cu numele lui în email
        $this->product->delete();
        $order = Order::first();
        $mail = new OrderConfirmation($order);
        $mail->assertHasSubject("Am primit comanda ta #{$order->order_number}");
        foreach (['Buchet test', '135 RON', 'Test Client, 0711111111', 'Str. Test 1, Târgu Jiu, Gorj, 210001', "/orders/{$order->id}"] as $text) {
            $mail->assertSeeInHtml($text);
            $mail->assertSeeInText($text);
        }
        $mail->assertDontSeeInHtml('<b>La mulți ani</b>', false);
        $mail->assertSeeInText('„<b>La mulți ani</b>”');
    }

    public function test_order_is_kept_when_email_cannot_be_queued(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('coada nu răspunde'));

        $this->checkout($this->items(), 125)->assertCreated();
        $this->assertSame(1, Order::count());
    }

    public function test_coupon_with_decimals_and_expired_coupon(): void
    {
        $this->product->update(['price' => 336.95]);
        $coupon = Coupon::create(['code' => 'TEST10', 'type' => 'percent', 'value' => 10, 'min_subtotal' => 300, 'is_active' => true]);

        $this->postJson('/api/coupons/apply', ['code' => 'test10', 'subtotal' => 336.95])->assertOk()->assertJsonPath('couponCode', 'TEST10');
        $this->quote($this->items(), 'TEST10')->assertJsonPath('discount', 33.7)->assertJsonPath('total', 303.25);

        $this->checkout($this->items(), 303.25, 'TEST10')->assertCreated();
        $this->assertSame(1, $coupon->fresh()->used_count);

        // cuponul expiră cât timp clientul e în checkout
        $coupon->update(['expires_at' => now()->subMinute()]);
        $this->checkout($this->items(), 303.25, 'TEST10')->assertStatus(409)
            ->assertJsonPath('quote.coupon', null)->assertJsonPath('quote.total', 336.95);
        $this->assertSame(1, Order::count());
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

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

        $this->category = Category::forceCreate(['name' => 'Buchet']);
        $this->product = Product::forceCreate(['title' => 'Buchet test', 'slug' => 'buchet-test', 'price' => 100, 'published' => true]);
        $this->product->categories()->attach($this->category);
    }
}
