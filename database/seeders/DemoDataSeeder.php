<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    /**
     * Safe to run repeatedly: each run generates a new batch of demo
     * orders (with fresh, non-colliding codes) reusing the existing demo
     * merchants/drivers/vehicles, so a second demo:seed without
     * demo:clear adds another batch instead of failing on the unique
     * merchants.code. Everything stays flagged is_demo, so demo:clear
     * still removes all batches. The whole seed runs in one transaction
     * so a failure never leaves half-written demo data.
     */
    public function run(int $orderCount = 5000): bool
    {
        DB::transaction(fn () => $this->seed($orderCount));

        return true;
    }

    /** Highest numeric suffix among demo codes like ORD-95000, or $floor. */
    private function maxDemoCodeNumber(string $table, string $prefix, int $floor): int
    {
        $max = $floor;
        foreach (DB::table($table)->where('is_demo', 1)->where('code', 'like', $prefix . '-%')->pluck('code') as $code) {
            $suffix = substr((string) $code, strlen($prefix) + 1);
            if (is_numeric($suffix)) {
                $max = max($max, (int) $suffix);
            }
        }

        return $max;
    }

    /**
     * Id of the demo row with this code, creating it when missing. If the
     * code is taken by a real (non-demo) record, a suffixed demo code is
     * used instead so demo data never attaches to real records.
     */
    private function demoRowId(string $table, string $code, array $attributes): int
    {
        $existing = DB::table($table)->where('code', $code)->first();
        if ($existing && (int) $existing->is_demo === 1) {
            return (int) $existing->id;
        }
        if ($existing) {
            $n = 2;
            while (DB::table($table)->where('code', $code . '-D' . $n)->exists()) {
                $n++;
            }
            $code = $code . '-D' . $n;
        }

        return DB::table($table)->insertGetId(array_merge($attributes, ['code' => $code]));
    }

    private function seed(int $orderCount): void
    {
        config(['erp.audit_enabled' => false]);
        $now = now();

        $merchantNames = ['متجر النور', 'بازار الأمل', 'تجارة الخير', 'مكتبة الفجر', 'عالم الألعاب', 'بقالة الأسرة', 'مفروشات النخيل', 'صيدلية الأمل', 'مستحضرات ليان', 'أدوات منزلية سمارت', 'إلكترونيات الخليج', 'أزياء دبي', 'عطور الشرق', 'حلويات الشام', 'رياضة برو', 'أثاث البيت', 'هدايا ورد', 'تقنية بلس', 'أغذية طبيعية', 'جمالك'];
        $business = ['إلكترونيات', 'ملابس', 'أغذية', 'كتب', 'ألعاب', 'بقالة', 'مفروشات', 'صيدلية', 'مستحضرات تجميل', 'أدوات منزلية'];
        $merchantIds = [];
        foreach ($merchantNames as $i => $name) {
            $merchantIds[] = $this->demoRowId('merchants', 'MCH-' . str_pad((string) (900 + $i + 1), 4, '0', STR_PAD_LEFT), [
                'name' => $name . ' (تجربة)',
                'phone' => '05' . str_pad((string) (10000000 + $i * 137), 8, '0', STR_PAD_LEFT),
                'business_type' => $business[$i % count($business)],
                'commission_type' => $i % 4 === 0 ? 'fixed' : 'percent',
                'commission_value' => $i % 4 === 0 ? 12 : 5 + ($i % 11),
                'settlement_cycle' => ['weekly', 'biweekly', 'monthly'][$i % 3],
                'paid_amount' => 0,
                'is_active' => 1,
                'is_demo' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $driverNames = ['محمد علي', 'عمر حسن', 'كريم سعيد', 'أحمد محمود', 'خالد عبدالله', 'سامي فؤاد', 'يوسف إبراهيم', 'طارق منصور', 'هشام جمال', 'وليد فاروق', 'عادل ناصر', 'رامي حسان', 'فادي عمر', 'نبيل كامل', 'سليم حاتم', 'مازن رشيد', 'باسم وليد', 'حسام الدين', 'عمرو خالد', 'شريف منير', 'تامر حسني', 'وائل جمعة', 'إيهاب توفيق', 'محمود سعد', 'أشرف زكي'];
        $driverIds = [];
        foreach ($driverNames as $i => $name) {
            $driverIds[] = $this->demoRowId('drivers', 'DRV-' . str_pad((string) (900 + $i + 1), 4, '0', STR_PAD_LEFT), [
                'name' => $name,
                'phone' => '05' . str_pad((string) (20000000 + $i * 211), 8, '0', STR_PAD_LEFT),
                'vehicle_type' => $i % 3 === 0 ? 'motorcycle' : 'car',
                'commission_per_delivery' => 4 + ($i % 5),
                'commission_amount' => 0,
                'advances' => ($i % 6) * 50,
                'status' => 'active',
                'is_demo' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (range(1, 16) as $i) {
            $this->demoRowId('vehicles', 'VEH-' . str_pad((string) (900 + $i), 4, '0', STR_PAD_LEFT), [
                'plate_number' => 'دبي ' . (10000 + $i * 37),
                'driver_id' => $driverIds[$i - 1],
                'fuel_cost' => 300 + $i * 20,
                'maintenance_cost' => 100 + $i * 15,
                'insurance_cost' => 1200,
                'odometer' => 10000 + $i * 2500,
                'status' => 'active',
                'is_demo' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $zoneIds = DB::table('zones')->pluck('id')->all();
        if (empty($zoneIds)) {
            (new ZonesSeeder())->run();
            $zoneIds = DB::table('zones')->pluck('id')->all();
        }

        $customers = ['خالد المالكي', 'منى الحربي', 'فهد علي', 'وليد الدواس', 'سلطان سعيد', 'سعد عبدالله', 'هيا حسن', 'محمد علي', 'منى فؤاد', 'تالا الشمري', 'ريم إبراهيم', 'ياسمين عبدالله', 'شيخة الدواس', 'يوسف علي', 'لمى جمال', 'جود الدواس', 'هند سالم', 'ماجد سعيد', 'خديجة فؤاد', 'راشد الدواس'];
        $statuses = ['new', 'preparing', 'out_for_delivery', 'delivered', 'postponed', 'no_answer', 'rejected', 'returned'];
        $payments = ['cash', 'cash', 'cash', 'bank_transfer', 'bank_transfer', 'card', 'partial'];
        $fees = [15, 20, 25, 30, 35, 40, 50];
        $startCode = $this->maxDemoCodeNumber('orders', 'ORD', 90000);
        $treasuryStart = $this->maxDemoCodeNumber('treasury_transactions', 'TRX', 90000);
        $returnStart = $this->maxDemoCodeNumber('returns', 'RET', 90000);
        $expenseStart = $this->maxDemoCodeNumber('expenses', 'EXP', 90000);

        $orders = [];
        $treasury = [];
        $returns = [];
        $transfers = [];
        for ($i = 1; $i <= $orderCount; $i++) {
            $daysAgo = (int) floor(pow(mt_rand(0, 1000) / 1000, 1.4) * 60);
            $date = now()->subDays($daysAgo);
            if ($daysAgo > 7) {
                $status = mt_rand(1, 100) <= 88 ? 'delivered' : (mt_rand(1, 100) <= 55 ? 'returned' : $statuses[mt_rand(0, 7)]);
            } elseif ($daysAgo > 1) {
                $status = mt_rand(1, 100) <= 70 ? 'delivered' : $statuses[mt_rand(0, 7)];
            } else {
                $status = $statuses[mt_rand(0, 5)];
            }
            $value = [100, 150, 180, 250, 300, 400, 450, 550, 650, 800, 1000][mt_rand(0, 10)];
            $fee = $fees[mt_rand(0, count($fees) - 1)];
            $collected = $status === 'delivered' ? $value + $fee : 0;
            $merchantId = $merchantIds[mt_rand(0, count($merchantIds) - 1)];
            $driverId = $driverIds[mt_rand(0, count($driverIds) - 1)];
            $code = 'ORD-' . ($startCode + $i);
            $orders[] = [
                'code' => $code,
                'order_date' => $date->toDateString(),
                'merchant_id' => $merchantId,
                'customer_name' => $customers[mt_rand(0, count($customers) - 1)],
                'customer_phone' => '05' . str_pad((string) mt_rand(10000000, 99999999), 8, '0', STR_PAD_LEFT),
                'zone_id' => $zoneIds[mt_rand(0, count($zoneIds) - 1)],
                'address' => 'شارع ' . mt_rand(1, 400) . '، مبنى ' . mt_rand(1, 90),
                'driver_id' => $driverId,
                'order_value' => $value,
                'delivery_fee' => $fee,
                'payment_method' => $payments[mt_rand(0, count($payments) - 1)],
                'status' => $status,
                'attempts' => $status === 'delivered' ? mt_rand(1, 3) : mt_rand(0, 3),
                'collected_amount' => $collected,
                'transfer_status' => $status === 'delivered' && mt_rand(1, 100) <= 60 ? 'completed' : null,
                'return_status' => $status === 'returned' ? 'returned' : null,
                'merchant_commission_amount' => $status === 'delivered' ? \App\Support\Money::percent((string) $value, '8') : 0,
                'driver_commission_amount' => $status === 'delivered' ? 5 : 0,
                'notes' => null,
                'is_demo' => 1,
                'created_at' => $date, 'updated_at' => $date,
            ];
            if ($status === 'delivered' && mt_rand(1, 100) <= 70) {
                $treasury[] = [
                    'code' => 'TRX-' . ($treasuryStart + count($treasury) + 1),
                    'transaction_date' => $date->toDateString(),
                    'type' => 'income', 'category' => 'cash_collection',
                    'amount' => $collected, 'payment_method' => 'cash',
                    'order_id' => null, 'merchant_id' => $merchantId, 'driver_id' => $driverId,
                    'from_account' => 'driver', 'to_account' => 'treasury',
                    'notes' => 'تحصيل طلب ' . $code, 'is_demo' => 1,
                    'created_at' => $date, 'updated_at' => $date,
                ];
            }
            if ($status === 'returned') {
                $returns[] = [
                    'code' => 'RET-' . ($returnStart + count($returns) + 1),
                    'order_id' => null, 'merchant_id' => $merchantId, 'driver_id' => $driverId,
                    'reason' => ['تأخر التوصيل', 'العميل غيّر رأيه', 'العميل غير راضٍ', 'خطأ في الطلب', 'منتج تالف'][mt_rand(0, 4)],
                    'current_location' => ['with_driver', 'warehouse', 'with_merchant'][mt_rand(0, 2)],
                    'status' => ['pending', 'in_warehouse', 'received'][mt_rand(0, 2)],
                    'merchant_received' => ['yes', 'no', 'waiting'][mt_rand(0, 2)],
                    'warehouse_date' => $date->toDateString(),
                    'driver_return_date' => $date->copy()->addDays(2)->toDateString(),
                    'notes' => null, 'is_demo' => 1,
                    'created_at' => $date, 'updated_at' => $date,
                ];
                // order_id filled after orders are inserted, by matching sequence below.
                $returns[count($returns) - 1]['_order_code'] = $code;
            }
            if (count($orders) >= 500) {
                DB::table('orders')->insert($orders);
                $orders = [];
            }
        }
        if ($orders) {
            DB::table('orders')->insert($orders);
        }
        foreach (array_chunk($treasury, 500) as $chunk) {
            DB::table('treasury_transactions')->insert($chunk);
        }
        if ($returns) {
            $codeToId = DB::table('orders')->where('is_demo', 1)->pluck('id', 'code');
            foreach ($returns as &$r) {
                $r['order_id'] = $codeToId[$r['_order_code']] ?? null;
                unset($r['_order_code']);
            }
            unset($r);
            $returns = array_values(array_filter($returns, fn ($r) => $r['order_id']));
            foreach (array_chunk($returns, 500) as $chunk) {
                DB::table('returns')->insert($chunk);
            }
        }

        $expenseCats = ['fuel', 'maintenance', 'salaries', 'rent', 'office', 'insurance', 'other'];
        $expenses = [];
        for ($i = 1; $i <= 186; $i++) {
            $expenses[] = [
                'code' => 'EXP-' . ($expenseStart + $i),
                'expense_date' => now()->subDays(mt_rand(0, 60))->toDateString(),
                'category' => $expenseCats[mt_rand(0, count($expenseCats) - 1)],
                'amount' => mt_rand(50, 1500),
                'driver_id' => $driverIds[mt_rand(0, count($driverIds) - 1)],
                'vehicle_id' => null,
                'payment_method' => mt_rand(0, 1) ? 'cash' : 'bank_transfer',
                'notes' => 'مصروف تجريبي', 'is_demo' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        DB::table('expenses')->insert($expenses);

        for ($i = 1; $i <= 8; $i++) {
            $this->demoRowId('alerts', 'ALR-' . (900 + $i), [
                'alert_date' => now()->subDays($i)->toDateString(),
                'type' => ['مرتجع', 'تأخير', 'مندوب'][$i % 3],
                'source' => ['RETURNS', 'ORDERS', 'DRIVERS'][$i % 3],
                'reference_code' => 'ORD-' . (90000 + $i * 111),
                'severity' => ['critical', 'high', 'medium'][$i % 3],
                'message' => 'تنبيه تجريبي يحتاج متابعة',
                'financial_impact' => -mt_rand(100, 1000),
                'status' => 'open',
                'required_action' => 'التواصل مع المندوب والتاجر',
                'is_demo' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        config(['erp.audit_enabled' => true]);
    }
}
