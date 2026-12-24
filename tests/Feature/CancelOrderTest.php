<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CancelOrderTest extends TestCase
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

    private function user(string $email = 'client@example.com'): User
    {
        return User::forceCreate([
            'first_name' => 'Client',
            'last_name' => 'Test',
            'email' => $email,
            'password' => 'parola-test',
        ]);
    }

    private function order(User $user, array $attributes = []): Order
    {
        return Order::create([
            'total_price' => 125,
            'subtotal' => 100,
            'transport' => 25,
            'discount' => 0,
            'status' => 'pending',
            'payment_method' => 'card',
            'delivery_date' => now()->addDays(5),
            'created_by' => $user->id,
            ...$attributes,
        ]);
    }

    public function test_customer_can_cancel_pending_order_and_history_is_saved(): void
    {
        $user = $this->user();
        $order = $this->order($user);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('status', 'canceled')
            ->assertJsonPath('status_logs.0.status', 'canceled');

        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'status' => 'canceled',
            'created_by' => $user->id,
        ]);
    }

    public function test_coupon_is_released_only_once(): void
    {
        $user = $this->user();
        $coupon = Coupon::create([
            'code' => 'TEST10',
            'type' => 'percent',
            'value' => 10,
            'min_subtotal' => 0,
            'is_active' => true,
            'used_count' => 3,
        ]);
        $order = $this->order($user, ['coupon_code' => 'TEST10']);

        $this->actingAs($user, 'sanctum');
        $this->postJson("/api/orders/{$order->id}/cancel")->assertOk();
        $this->postJson("/api/orders/{$order->id}/cancel")->assertStatus(409);

        $this->assertEquals(2, $coupon->fresh()->used_count);
    }

    public function test_order_past_pending_cannot_be_canceled(): void
    {
        $user = $this->user();
        $this->actingAs($user, 'sanctum');

        foreach (['processing', 'preparing', 'shipped', 'delivered', 'delivery_failed'] as $status) {
            $order = $this->order($user, ['status' => $status]);

            $this->postJson("/api/orders/{$order->id}/cancel")->assertStatus(409);
            $this->assertSame($status, $order->fresh()->status);
        }
    }

    public function test_other_users_and_guests_cannot_cancel(): void
    {
        $order = $this->order($this->user());

        $this->postJson("/api/orders/{$order->id}/cancel")->assertUnauthorized();

        $this->actingAs($this->user('altul@example.com'), 'sanctum')
            ->postJson("/api/orders/{$order->id}/cancel")
            ->assertNotFound();

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_status_can_be_changed_without_a_user(): void
    {
        $order = $this->order($this->user());

        $order->setStatus('processing');

        $log = DB::table('order_status_logs')->where('order_id', $order->id)->first();
        $this->assertSame('processing', $log->status);
        $this->assertNull($log->created_by);
    }
}
