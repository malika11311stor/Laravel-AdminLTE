<?php
namespace Database\Seeders;
use App\Models\Setting;
use Illuminate\Database\Seeder;
class SettingsSeeder extends Seeder {
    public function run(): void {
        $settings = [
            ['company_name', 'شركة التوصيل', 'general', 'اسم الشركة'],
            ['currency', 'د.إ', 'general', 'العملة'],
            ['default_delivery_fee', '25', 'fees', 'رسوم التوصيل الافتراضية'],
            ['default_return_fee', '15', 'fees', 'رسوم المرتجع الافتراضية'],
            ['driver_commission_per_delivery', '5', 'fees', 'عمولة المندوب لكل تسليم'],
        ];
        foreach ($settings as [$key, $value, $group, $label]) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group, 'label' => $label]);
        }
    }
}
