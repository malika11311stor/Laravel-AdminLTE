<?php

namespace App\Support;

class Erp
{
    public static function orderStatuses(): array
    {
        return [
            'new' => 'جديد',
            'preparing' => 'قيد التجهيز',
            'out_for_delivery' => 'خرج للتوصيل',
            'delivered' => 'تم التسليم',
            'postponed' => 'مؤجل',
            'no_answer' => 'لا يرد',
            'rejected' => 'مرفوض',
            'returned' => 'مرتجع',
        ];
    }

    public static function paymentMethods(): array
    {
        return ['cash' => 'كاش', 'bank_transfer' => 'تحويل بنكي', 'card' => 'بطاقة', 'partial' => 'جزئي'];
    }

    public static function accounts(): array
    {
        return ['company' => 'حساب الشركة', 'merchant' => 'حساب التاجر', 'manager' => 'حساب المدير', 'driver' => 'حساب المندوب', 'treasury' => 'خزنة الشركة'];
    }

    public static function expenseCategories(): array
    {
        return ['fuel' => 'بنزين', 'maintenance' => 'صيانة', 'salaries' => 'رواتب', 'rent' => 'إيجار', 'office' => 'أدوات مكتبية', 'insurance' => 'تأمين', 'other' => 'أخرى'];
    }

    public static function treasuryCategories(): array
    {
        return ['cash_collection' => 'تحصيل نقدي', 'partial_collection' => 'تحصيل جزئي'] + self::expenseCategories() + ['merchant_settlement' => 'تسوية تاجر', 'driver_commission' => 'عمولة مندوب'];
    }

    public static function roles(): array
    {
        return ['Admin' => 'مدير عام', 'Accountant' => 'محاسب', 'Ops' => 'مشرف عمليات', 'Manager' => 'مدير', 'Driver' => 'مندوب'];
    }

    public static function label(array $map, $key): string
    {
        return $map[$key] ?? (string) $key;
    }

    public static function money($value): string
    {
        return Money::format($value === null ? null : (string) $value) . ' ' . config('erp.currency', 'د.إ');
    }
}
