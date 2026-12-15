<?php

namespace Tests\Feature;

use App\Exports\ResourceExport;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\TreasuryTransaction;
use App\Models\User;
use App\Support\Resources;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    /** @return array{0: User, 1: Driver, 2: Driver, 3: Order, 4: Order} */
    private function driverWithOrders(): array
    {
        $merchant = Merchant::create(['name' => 'تاجر', 'commission_type' => 'percent', 'commission_value' => 10]);
        $mine = Driver::create(['name' => 'مندوبي', 'commission_per_delivery' => 5]);
        $other = Driver::create(['name' => 'مندوب آخر', 'commission_per_delivery' => 5]);
        $user = User::create(['name' => 'مندوب', 'email' => 'd1@example.com', 'password' => 'password', 'driver_id' => $mine->id]);
        $user->assignRole('Driver');
        $mk = fn (Driver $d, string $customer) => Order::create([
            'merchant_id' => $merchant->id, 'driver_id' => $d->id,
            'customer_name' => $customer, 'customer_phone' => '0500000000',
            'order_date' => now()->toDateString(), 'order_value' => 100, 'delivery_fee' => 25,
            'status' => 'out_for_delivery', 'payment_method' => 'cash',
        ]);

        return [$user, $mine, $other, $mk($mine, 'عميل خاص بي'), $mk($other, 'عميل مندوب آخر')];
    }

    public function test_driver_only_sees_and_exports_own_orders(): void
    {
        [$user, , , $own, $foreign] = $this->driverWithOrders();

        $this->actingAs($user)->get('/erp/orders')
            ->assertOk()->assertSee('عميل خاص بي')->assertDontSee('عميل مندوب آخر');

        $export = new ResourceExport(Resources::get('orders'), 'orders', $user);
        $rows = $export->collection();
        $this->assertCount(1, $rows);
        $this->assertSame($own->code, $rows->first()[0]);

        // Unlinked driver account sees/exports nothing, never everything.
        $unlinked = User::create(['name' => 'بلا مندوب', 'email' => 'd2@example.com', 'password' => 'password']);
        $unlinked->assignRole('Driver');
        $this->actingAs($unlinked)->get('/erp/orders')->assertOk()->assertDontSee('عميل خاص بي');
        $this->assertCount(0, (new ResourceExport(Resources::get('orders'), 'orders', $unlinked))->collection());
    }

    public function test_driver_cannot_edit_delete_or_change_status_of_foreign_order(): void
    {
        [$user, , $other, $own, $foreign] = $this->driverWithOrders();

        $this->actingAs($user)->get("/erp/orders/{$foreign->id}/edit")->assertForbidden();
        $this->actingAs($user)->put("/erp/orders/{$foreign->id}", [
            'order_date' => now()->toDateString(), 'merchant_id' => $foreign->merchant_id,
            'customer_name' => 'مخترق', 'customer_phone' => '05', 'order_value' => 1,
            'driver_id' => $other->id, 'status' => 'delivered',
        ])->assertForbidden();
        $this->actingAs($user)->delete("/erp/orders/{$foreign->id}")->assertForbidden();
        $this->actingAs($user)->post("/orders/{$foreign->id}/status", ['status' => 'delivered'])->assertForbidden();
        $this->assertSame('out_for_delivery', $foreign->fresh()->status);
        $this->assertSame('عميل مندوب آخر', $foreign->fresh()->customer_name);

        // Own order: status change works, reassignment to another driver does not.
        $this->actingAs($user)->post("/orders/{$own->id}/status", ['status' => 'delivered'])->assertRedirect();
        $this->assertSame('delivered', $own->fresh()->status);
    }

    public function test_driver_cannot_import_orders(): void
    {
        [$user] = $this->driverWithOrders();
        $path = tempnam(sys_get_temp_dir(), 'orders') . '.csv';
        file_put_contents($path, "customer_name,customer_phone\nعميل,05\n");
        $file = new \Illuminate\Http\UploadedFile($path, 'orders.csv', 'text/csv', null, true);
        $this->actingAs($user)->post('/erp/orders/import', ['file' => $file])->assertForbidden();
    }

    public function test_merchant_with_related_records_cannot_be_deleted(): void
    {
        $merchant = Merchant::create(['name' => 'تاجر له طلبات']);
        $order = Order::create([
            'merchant_id' => $merchant->id, 'customer_name' => 'عميل', 'customer_phone' => '05',
            'order_date' => now()->toDateString(), 'order_value' => 100, 'status' => 'delivered',
        ]);
        TreasuryTransaction::create([
            'transaction_date' => now()->toDateString(), 'type' => 'income', 'category' => 'cash_collection',
            'amount' => 100, 'merchant_id' => $merchant->id, 'order_id' => $order->id,
        ]);

        // Controller refuses with an error and keeps everything.
        $this->actingAs($this->admin())->delete("/erp/merchants/{$merchant->id}")
            ->assertSessionHasErrors('delete');
        $this->assertNotNull(Merchant::find($merchant->id));
        $this->assertNotNull(Order::find($order->id));
        $this->assertSame(1, TreasuryTransaction::where('merchant_id', $merchant->id)->count());

        // Model layer refuses too.
        try {
            $merchant->delete();
            $this->fail('Deleting a merchant with related records should throw.');
        } catch (\DomainException) {
            $this->assertNotNull(Merchant::find($merchant->id));
        }

        // A merchant with no related records can still be deleted.
        $empty = Merchant::create(['name' => 'تاجر فارغ']);
        $this->actingAs($this->admin())->delete("/erp/merchants/{$empty->id}")->assertRedirect();
        $this->assertNull(Merchant::find($empty->id));
    }

    public function test_auth_links_are_disabled_consistently(): void
    {
        $this->assertFalse(config('adminlte.register_url'));
        $this->assertFalse(config('adminlte.password_reset_url'));
        $this->get('/login')->assertOk()
            ->assertDontSee(__('adminlte::adminlte.register_a_new_membership'))
            ->assertDontSee(__('adminlte::adminlte.i_forgot_my_password'));
        $this->get('/register')->assertNotFound();
    }

    public function test_demo_seed_second_run_adds_another_batch(): void
    {
        Artisan::call('demo:seed', ['count' => 30]);
        $merchants = Merchant::where('is_demo', true)->count();
        $drivers = Driver::where('is_demo', true)->count();
        $this->assertSame(30, Order::where('is_demo', true)->count());

        // Second run without demo:clear: a new batch, no code collisions,
        // demo merchants/drivers are reused rather than duplicated.
        Artisan::call('demo:seed', ['count' => 30]);
        $this->assertSame(60, Order::where('is_demo', true)->count());
        $this->assertSame($merchants, Merchant::where('is_demo', true)->count());
        $this->assertSame($drivers, Driver::where('is_demo', true)->count());
        $codes = Order::where('is_demo', true)->pluck('code');
        $this->assertSame($codes->count(), $codes->unique()->count());

        // demo:clear still removes every batch.
        Artisan::call('demo:clear');
        $this->assertSame(0, Order::where('is_demo', true)->count());
        $this->assertSame(0, Merchant::where('is_demo', true)->count());
    }

    public function test_edit_form_status_change_runs_delivery_accounting_and_history(): void
    {
        $merchant = Merchant::create(['name' => 'تاجر', 'commission_type' => 'percent', 'commission_value' => 10]);
        $driver = Driver::create(['name' => 'مندوب', 'commission_per_delivery' => 5]);
        $order = Order::create([
            'merchant_id' => $merchant->id, 'driver_id' => $driver->id,
            'customer_name' => 'عميل', 'customer_phone' => '05',
            'order_date' => now()->toDateString(), 'order_value' => 100, 'delivery_fee' => 25,
            'status' => 'out_for_delivery', 'payment_method' => 'cash',
        ]);

        $this->actingAs($this->admin())->put("/erp/orders/{$order->id}", [
            'order_date' => now()->toDateString(), 'merchant_id' => $merchant->id,
            'customer_name' => 'عميل', 'customer_phone' => '05', 'order_value' => 100,
            'delivery_fee' => 25, 'driver_id' => $driver->id, 'payment_method' => 'cash',
            'status' => 'delivered',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('delivered', $order->status);
        $this->assertEquals(125, (float) $order->collected_amount);
        $this->assertEquals(10, (float) $order->merchant_commission_amount);
        $this->assertEquals(5, (float) $order->driver_commission_amount);
        $this->assertSame(1, TreasuryTransaction::where('order_id', $order->id)->where('category', 'cash_collection')->count());
        $this->assertTrue(OrderStatusHistory::where('order_id', $order->id)
            ->where('old_status', 'out_for_delivery')->where('new_status', 'delivered')->exists());
    }

    public function test_edit_form_invalid_transition_rolls_back_other_changes(): void
    {
        $merchant = Merchant::create(['name' => 'تاجر']);
        $order = Order::create([
            'merchant_id' => $merchant->id, 'customer_name' => 'عميل أصلي', 'customer_phone' => '05',
            'order_date' => now()->toDateString(), 'order_value' => 100, 'status' => 'new',
        ]);

        $this->actingAs($this->admin())->put("/erp/orders/{$order->id}", [
            'order_date' => now()->toDateString(), 'merchant_id' => $merchant->id,
            'customer_name' => 'اسم معدّل', 'customer_phone' => '05', 'order_value' => 999,
            'status' => 'delivered',
        ])->assertSessionHasErrors('status');

        $order->refresh();
        $this->assertSame('new', $order->status);
        $this->assertSame('عميل أصلي', $order->customer_name);
        $this->assertEquals(100, (float) $order->order_value);
    }

    public function test_creating_order_directly_as_delivered_runs_accounting(): void
    {
        $merchant = Merchant::create(['name' => 'تاجر', 'commission_type' => 'percent', 'commission_value' => 10]);
        $driver = Driver::create(['name' => 'مندوب', 'commission_per_delivery' => 5]);

        $this->actingAs($this->admin())->post('/erp/orders', [
            'order_date' => now()->toDateString(), 'merchant_id' => $merchant->id,
            'customer_name' => 'عميل', 'customer_phone' => '05', 'order_value' => 100,
            'delivery_fee' => 25, 'driver_id' => $driver->id, 'payment_method' => 'cash',
            'status' => 'delivered',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('delivered', $order->status);
        $this->assertEquals(125, (float) $order->collected_amount);
        $this->assertSame(1, TreasuryTransaction::where('order_id', $order->id)->count());
        $this->assertGreaterThanOrEqual(3, OrderStatusHistory::where('order_id', $order->id)->count());
    }
}
