<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\TreasuryTransaction;
use App\Models\User;
use App\Models\Zone;
use App\Services\MerchantSettlementService;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class DeliveryErpTest extends TestCase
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

    public function test_guest_is_redirected_to_login_and_admin_sees_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->actingAs($this->admin())->get('/dashboard')->assertOk()->assertSee('لوحة التحكم');
    }

    public function test_zones_seeder_creates_206_uae_zones_and_system_starts_empty(): void
    {
        $this->assertSame(206, Zone::count());
        $this->assertSame(0, Order::count());
        $this->assertSame(0, Merchant::count());
    }

    public function test_order_lifecycle_and_money_cycle(): void
    {
        $merchant = Merchant::create(['name' => 'تاجر اختبار', 'commission_type' => 'percent', 'commission_value' => 10]);
        $driver = Driver::create(['name' => 'مندوب اختبار', 'commission_per_delivery' => 5]);
        $order = Order::create([
            'merchant_id' => $merchant->id, 'driver_id' => $driver->id,
            'customer_name' => 'عميل', 'customer_phone' => '0500000000',
            'order_date' => now()->toDateString(), 'order_value' => 100, 'delivery_fee' => 25,
            'status' => 'new', 'payment_method' => 'cash',
        ]);

        $service = app(OrderService::class);
        $service->changeStatus($order, 'out_for_delivery');
        $service->changeStatus($order->fresh(), 'delivered');

        $order->refresh();
        $this->assertSame('delivered', $order->status);
        $this->assertEquals(125, (float) $order->collected_amount);
        $this->assertEquals(10, (float) $order->merchant_commission_amount);
        $this->assertEquals(5, (float) $order->driver_commission_amount);
        $this->assertSame(1, TreasuryTransaction::where('order_id', $order->id)->count());
        $this->assertEquals(125, (float) TreasuryTransaction::where('order_id', $order->id)->value('amount'));

        $settlement = app(MerchantSettlementService::class)->settle($merchant);
        // net = collected 125 - delivery fee 25 - commission 10 = 90
        $this->assertEquals(90, (float) $settlement->net_amount);
        $this->assertNotNull($order->fresh()->settled_at);

        $this->expectException(\InvalidArgumentException::class);
        app(MerchantSettlementService::class)->settle($merchant->fresh());
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $merchant = Merchant::create(['name' => 'تاجر']);
        $order = Order::create([
            'merchant_id' => $merchant->id, 'customer_name' => 'عميل', 'customer_phone' => '05',
            'order_date' => now()->toDateString(), 'order_value' => 50, 'status' => 'new',
        ]);
        $this->expectException(\InvalidArgumentException::class);
        app(OrderService::class)->changeStatus($order, 'delivered');
    }

    public function test_driver_cannot_access_treasury_or_users(): void
    {
        $driverUser = User::create(['name' => 'مندوب', 'email' => 'driver@example.com', 'password' => 'password']);
        $driverUser->assignRole('Driver');
        $this->actingAs($driverUser)->get('/erp/treasury')->assertForbidden();
        $this->actingAs($driverUser)->get('/erp/users')->assertForbidden();
        $this->actingAs($driverUser)->get('/erp/orders')->assertOk();
    }

    public function test_demo_clear_preserves_real_records(): void
    {
        $real = Merchant::create(['name' => 'تاجر حقيقي']);
        Artisan::call('demo:seed', ['count' => 50]);
        $this->assertSame(50, Order::where('is_demo', true)->count());
        Artisan::call('demo:clear');
        $this->assertSame(0, Order::where('is_demo', true)->count());
        $this->assertSame(0, Merchant::where('is_demo', true)->count());
        $this->assertNotNull(Merchant::find($real->id));
        $this->assertSame(206, Zone::count());
    }

    public function test_merchant_import_from_csv(): void
    {
        $csv = "name,phone,commission_type,commission_value\nتاجر مستورد,0501111111,percent,8\n";
        $path = tempnam(sys_get_temp_dir(), 'merchants') . '.csv';
        file_put_contents($path, $csv);
        $file = new \Illuminate\Http\UploadedFile($path, 'merchants.csv', 'text/csv', null, true);
        $this->actingAs($this->admin())
            ->post('/erp/merchants/import', ['file' => $file])
            ->assertRedirect();
        $this->assertDatabaseHas('merchants', ['name' => 'تاجر مستورد']);
    }
}
