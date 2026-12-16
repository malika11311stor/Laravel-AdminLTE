<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Transfer;
use App\Models\TreasuryTransaction;
use App\Services\MerchantSettlementService;
use App\Services\OrderService;
use App\Support\Money;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialGuardrailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function deliveredOrder(array $merchantAttrs = [], array $orderAttrs = []): Order
    {
        $merchant = Merchant::create(array_merge(
            ['name' => 'تاجر', 'commission_type' => 'percent', 'commission_value' => '10'],
            $merchantAttrs
        ));
        $driver = Driver::create(['name' => 'مندوب', 'commission_per_delivery' => '5.25']);
        $order = Order::create(array_merge([
            'merchant_id' => $merchant->id, 'driver_id' => $driver->id,
            'customer_name' => 'عميل', 'customer_phone' => '0500000000',
            'order_date' => now()->toDateString(), 'order_value' => '100.00', 'delivery_fee' => '25.00',
            'status' => 'out_for_delivery', 'payment_method' => 'cash',
        ], $orderAttrs));
        app(OrderService::class)->changeStatus($order, 'delivered');

        return $order->fresh();
    }

    public function test_collection_is_recorded_exactly_once_on_repeat(): void
    {
        $order = $this->deliveredOrder();
        $service = app(OrderService::class);

        $first = TreasuryTransaction::where('order_id', $order->id)->firstOrFail();
        $again = $service->recordCollection($order);
        $third = $service->recordCollection($order);

        $this->assertSame($first->id, $again->id);
        $this->assertSame($first->id, $third->id);
        $this->assertSame(1, TreasuryTransaction::where('category', 'cash_collection')
            ->where('order_id', $order->id)->count());
        $this->assertSame('cash_collection:order:' . $order->id, $first->dedupe_key);
    }

    public function test_database_rejects_duplicate_dedupe_key(): void
    {
        $order = $this->deliveredOrder();

        $this->expectException(QueryException::class);
        TreasuryTransaction::create([
            'dedupe_key' => 'cash_collection:order:' . $order->id,
            'transaction_date' => now()->toDateString(), 'type' => 'income',
            'category' => 'cash_collection', 'amount' => '125.00',
            'order_id' => $order->id, 'merchant_id' => $order->merchant_id,
        ]);
    }

    public function test_manual_entries_without_dedupe_key_can_repeat(): void
    {
        foreach ([1, 2] as $i) {
            TreasuryTransaction::create([
                'transaction_date' => now()->toDateString(), 'type' => 'expense',
                'category' => 'fuel', 'amount' => '10.00',
            ]);
        }
        $this->assertSame(2, TreasuryTransaction::where('category', 'fuel')->count());
    }

    public function test_money_arithmetic_is_exact_decimal(): void
    {
        // Classic float traps.
        $this->assertSame('0.30', Money::add('0.10', '0.20'));
        $this->assertSame('2.68', Money::percent('26.75', '10')); // 2.675 half-up
        $this->assertSame('0.01', Money::percent('0.05', '10'));  // 0.005 half-up to 1 fils
        $this->assertSame('33.33', Money::percent('99.99', '33.33'));
        $this->assertSame('-1.01', Money::sub('1.00', '2.005'));
        $this->assertSame('1,234,567.89', Money::format('1234567.891'));
        $this->assertSame('0.00', Money::normalize(null));
    }

    public function test_commission_and_settlement_with_hard_decimals(): void
    {
        // order 26.75 + fee 7.10 = collected 33.85; commission 10% = 2.68 (half-up)
        $order = $this->deliveredOrder(
            ['commission_value' => '10'],
            ['order_value' => '26.75', 'delivery_fee' => '7.10']
        );
        $this->assertSame('33.85', Money::normalize((string) $order->collected_amount));
        $this->assertSame('2.68', Money::normalize((string) $order->merchant_commission_amount));
        $this->assertSame('5.25', Money::normalize((string) $order->driver_commission_amount));

        $settlement = app(MerchantSettlementService::class)->settle($order->merchant);
        // net = 33.85 - 7.10 - 2.68 = 24.07 exactly
        $this->assertSame('24.07', Money::normalize((string) $settlement->net_amount));
        $this->assertSame('33.85', Money::normalize((string) $settlement->collected_total));

        // Settlement side-effects carry dedupe keys, exactly one each.
        $this->assertSame(1, Transfer::where('dedupe_key', 'merchant_settlement:' . $settlement->id)->count());
        $this->assertSame(1, TreasuryTransaction::where('dedupe_key', 'merchant_settlement:' . $settlement->id)->count());
    }

    public function test_settlement_sums_many_small_amounts_exactly(): void
    {
        $merchant = Merchant::create(['name' => 'تاجر', 'commission_type' => 'fixed', 'commission_value' => '0.01']);
        $driver = Driver::create(['name' => 'مندوب']);
        for ($i = 0; $i < 10; $i++) {
            $order = Order::create([
                'merchant_id' => $merchant->id, 'driver_id' => $driver->id,
                'customer_name' => 'عميل', 'customer_phone' => '05',
                'order_date' => now()->toDateString(), 'order_value' => '0.10', 'delivery_fee' => '0.02',
                'status' => 'out_for_delivery', 'payment_method' => 'cash',
            ]);
            app(OrderService::class)->changeStatus($order, 'delivered');
        }
        $settlement = app(MerchantSettlementService::class)->settle($merchant);
        // collected 10*0.12=1.20, fees 0.20, commission 10*0.01=0.10, net 0.90
        $this->assertSame('1.20', Money::normalize((string) $settlement->collected_total));
        $this->assertSame('0.90', Money::normalize((string) $settlement->net_amount));
        $this->assertSame(10, TreasuryTransaction::where('category', 'cash_collection')->count());
    }
}
