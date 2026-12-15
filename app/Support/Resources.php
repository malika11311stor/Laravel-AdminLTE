<?php

namespace App\Support;

use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Merchant;
use App\Models\MerchantSettlement;
use App\Models\Order;
use App\Models\ReturnRecord;
use App\Models\Setting;
use App\Models\Transfer;
use App\Models\TreasuryTransaction;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Zone;

class Resources
{
    private static function f(string $name, string $label, string $type = 'text', array $extra = []): array
    {
        return array_merge(['name' => $name, 'label' => $label, 'type' => $type], $extra);
    }

    public static function all(): array
    {
        $all = ['Admin', 'Accountant', 'Ops', 'Manager', 'Driver'];
        $staff = ['Admin', 'Accountant', 'Ops', 'Manager'];
        $money = ['Admin', 'Accountant', 'Manager'];
        $ops = ['Admin', 'Ops', 'Manager'];

        return [
            'orders' => [
                'title' => 'الطلبات', 'model' => Order::class, 'icon' => 'fas fa-box',
                'roles' => $all, 'write_roles' => array_merge($ops, ['Driver']),
                'search' => ['code', 'customer_name', 'customer_phone', 'address'],
                'filters' => ['status' => Erp::orderStatuses(), 'payment_method' => Erp::paymentMethods()],
                'with' => ['merchant', 'driver', 'zone'],
                'columns' => ['code' => 'رقم الطلب', 'order_date' => 'التاريخ', 'merchant.name' => 'التاجر', 'customer_name' => 'العميل', 'customer_phone' => 'الهاتف', 'zone.district' => 'المنطقة', 'driver.name' => 'المندوب', 'order_value' => 'قيمة الطلب', 'delivery_fee' => 'رسوم التوصيل', 'collected_amount' => 'المحصّل', 'status' => 'الحالة'],
                'fields' => [
                    self::f('order_date', 'التاريخ', 'date', ['required' => true]),
                    self::f('merchant_id', 'التاجر', 'relation', ['model' => Merchant::class, 'display' => 'name', 'required' => true]),
                    self::f('customer_name', 'اسم العميل', 'text', ['required' => true]),
                    self::f('customer_phone', 'هاتف العميل', 'text', ['required' => true]),
                    self::f('zone_id', 'المنطقة', 'relation', ['model' => Zone::class, 'display' => 'district']),
                    self::f('address', 'العنوان'),
                    self::f('driver_id', 'المندوب', 'relation', ['model' => Driver::class, 'display' => 'name']),
                    self::f('order_value', 'قيمة الطلب', 'money', ['required' => true]),
                    self::f('delivery_fee', 'رسوم التوصيل', 'money'),
                    self::f('payment_method', 'طريقة الدفع', 'select', ['options' => Erp::paymentMethods()]),
                    self::f('status', 'الحالة', 'select', ['options' => Erp::orderStatuses()]),
                    self::f('attempts', 'محاولات', 'number'),
                    self::f('collected_amount', 'المحصّل', 'money'),
                    self::f('notes', 'ملاحظات', 'textarea'),
                ],
                'importable' => true,
            ],
            'merchants' => [
                'title' => 'التجار', 'model' => Merchant::class, 'icon' => 'fas fa-store',
                'roles' => $staff, 'write_roles' => $ops, 'search' => ['code', 'name', 'phone', 'business_type'], 'filters' => [],
                'columns' => ['code' => 'الكود', 'name' => 'اسم التاجر', 'phone' => 'الهاتف', 'business_type' => 'النشاط', 'commission_type' => 'نوع العمولة', 'commission_value' => 'قيمة العمولة', 'settlement_cycle' => 'دورة التسوية', 'paid_amount' => 'المدفوع'],
                'fields' => [
                    self::f('name', 'اسم التاجر', 'text', ['required' => true]),
                    self::f('phone', 'الهاتف'),
                    self::f('business_type', 'اسم النشاط'),
                    self::f('commission_type', 'نوع العمولة', 'select', ['options' => ['percent' => 'نسبة %', 'fixed' => 'ثابت']]),
                    self::f('commission_value', 'قيمة العمولة', 'money'),
                    self::f('settlement_cycle', 'دورة التسوية', 'select', ['options' => ['weekly' => 'أسبوعي', 'biweekly' => 'نصف شهري', 'monthly' => 'شهري']]),
                    self::f('is_active', 'نشط', 'boolean'),
                ],
                'importable' => true,
            ],
            'drivers' => [
                'title' => 'المناديب', 'model' => Driver::class, 'icon' => 'fas fa-motorcycle',
                'roles' => $staff, 'write_roles' => $ops, 'search' => ['code', 'name', 'phone'], 'filters' => ['status' => ['active' => 'نشط', 'inactive' => 'غير نشط']],
                'columns' => ['code' => 'الكود', 'name' => 'الاسم', 'phone' => 'الهاتف', 'vehicle_type' => 'المركبة', 'commission_per_delivery' => 'عمولة/تسليم', 'advances' => 'سلف', 'status' => 'الحالة'],
                'fields' => [
                    self::f('name', 'الاسم', 'text', ['required' => true]),
                    self::f('phone', 'الهاتف'),
                    self::f('vehicle_type', 'المركبة', 'select', ['options' => ['car' => 'سيارة', 'motorcycle' => 'دراجة']]),
                    self::f('commission_per_delivery', 'عمولة لكل تسليم', 'money'),
                    self::f('advances', 'سلف', 'money'),
                    self::f('status', 'الحالة', 'select', ['options' => ['active' => 'نشط', 'inactive' => 'غير نشط']]),
                ],
                'importable' => true,
            ],
            'treasury' => [
                'title' => 'الخزنة', 'model' => TreasuryTransaction::class, 'icon' => 'fas fa-cash-register',
                'roles' => $money, 'write_roles' => ['Admin', 'Accountant'],
                'search' => ['code', 'category', 'notes'], 'filters' => ['type' => ['income' => 'دخل', 'expense' => 'مصروف']],
                'with' => ['order', 'merchant', 'driver'],
                'columns' => ['code' => 'الكود', 'transaction_date' => 'التاريخ', 'type' => 'النوع', 'category' => 'الفئة', 'amount' => 'المبلغ', 'payment_method' => 'طريقة الدفع', 'from_account' => 'من حساب', 'to_account' => 'إلى حساب'],
                'fields' => [
                    self::f('transaction_date', 'التاريخ', 'date', ['required' => true]),
                    self::f('type', 'النوع', 'select', ['options' => ['income' => 'دخل', 'expense' => 'مصروف']]),
                    self::f('category', 'الفئة', 'select', ['options' => Erp::treasuryCategories()]),
                    self::f('amount', 'المبلغ', 'money', ['required' => true]),
                    self::f('payment_method', 'طريقة الدفع', 'select', ['options' => Erp::paymentMethods()]),
                    self::f('order_id', 'الطلب', 'relation', ['model' => Order::class, 'display' => 'code']),
                    self::f('merchant_id', 'التاجر', 'relation', ['model' => Merchant::class, 'display' => 'name']),
                    self::f('driver_id', 'المندوب', 'relation', ['model' => Driver::class, 'display' => 'name']),
                    self::f('from_account', 'من حساب', 'select', ['options' => Erp::accounts()]),
                    self::f('to_account', 'إلى حساب', 'select', ['options' => Erp::accounts()]),
                    self::f('notes', 'ملاحظات', 'textarea'),
                ],
            ],
            'transfers' => [
                'title' => 'التحويلات البنكية', 'model' => Transfer::class, 'icon' => 'fas fa-exchange-alt',
                'roles' => $money, 'write_roles' => ['Admin', 'Accountant'],
                'search' => ['code', 'invoice_number', 'reference_number', 'bank'],
                'filters' => ['status' => ['pending' => 'قيد الانتظار', 'verified' => 'تم التحقق', 'rejected' => 'مرفوض', 'completed' => 'مكتمل']],
                'with' => ['order', 'merchant', 'driver'],
                'columns' => ['code' => 'الكود', 'transfer_date' => 'التاريخ', 'order.code' => 'الطلب', 'merchant.name' => 'التاجر', 'amount' => 'المبلغ', 'bank' => 'البنك', 'reference_number' => 'رقم المرجع', 'status' => 'الحالة'],
                'fields' => [
                    self::f('transfer_date', 'التاريخ', 'date', ['required' => true]),
                    self::f('transfer_time', 'الوقت', 'time'),
                    self::f('order_id', 'الطلب', 'relation', ['model' => Order::class, 'display' => 'code']),
                    self::f('invoice_number', 'رقم الفاتورة'),
                    self::f('merchant_id', 'التاجر', 'relation', ['model' => Merchant::class, 'display' => 'name']),
                    self::f('driver_id', 'المندوب', 'relation', ['model' => Driver::class, 'display' => 'name']),
                    self::f('amount', 'المبلغ', 'money', ['required' => true]),
                    self::f('from_account', 'من حساب', 'select', ['options' => Erp::accounts()]),
                    self::f('to_account', 'إلى حساب', 'select', ['options' => Erp::accounts()]),
                    self::f('bank', 'البنك'),
                    self::f('reference_number', 'رقم المرجع'),
                    self::f('status', 'الحالة', 'select', ['options' => ['pending' => 'قيد الانتظار', 'verified' => 'تم التحقق', 'rejected' => 'مرفوض', 'completed' => 'مكتمل']]),
                    self::f('attachment_url', 'رابط المرفق'),
                    self::f('notes', 'ملاحظات', 'textarea'),
                ],
            ],
            'returns' => [
                'title' => 'المرتجعات', 'model' => ReturnRecord::class, 'icon' => 'fas fa-undo',
                'roles' => $staff, 'write_roles' => $ops, 'search' => ['code', 'reason'],
                'filters' => ['status' => ['pending' => 'معلق', 'in_warehouse' => 'في المخزن', 'received' => 'تم الاستلام']],
                'with' => ['order', 'merchant', 'driver'],
                'columns' => ['code' => 'الكود', 'order.code' => 'الطلب', 'merchant.name' => 'التاجر', 'driver.name' => 'المندوب', 'reason' => 'السبب', 'current_location' => 'الموقع الحالي', 'status' => 'الحالة', 'merchant_received' => 'استلمه التاجر؟'],
                'fields' => [
                    self::f('order_id', 'الطلب', 'relation', ['model' => Order::class, 'display' => 'code', 'required' => true]),
                    self::f('merchant_id', 'التاجر', 'relation', ['model' => Merchant::class, 'display' => 'name']),
                    self::f('driver_id', 'المندوب', 'relation', ['model' => Driver::class, 'display' => 'name']),
                    self::f('reason', 'السبب'),
                    self::f('current_location', 'الموقع الحالي', 'select', ['options' => ['with_driver' => 'مع المندوب', 'warehouse' => 'في المخزن', 'with_customer' => 'عند العميل', 'with_merchant' => 'عند التاجر', 'not_received' => 'لم يتم الاستلام']]),
                    self::f('status', 'الحالة', 'select', ['options' => ['pending' => 'معلق', 'in_warehouse' => 'في المخزن', 'received' => 'تم الاستلام']]),
                    self::f('merchant_received', 'استلمه التاجر؟', 'select', ['options' => ['yes' => 'نعم', 'no' => 'لا', 'waiting' => 'في الانتظار']]),
                    self::f('warehouse_date', 'تاريخ المخزن', 'date'),
                    self::f('driver_return_date', 'تاريخ إعادة المندوب', 'date'),
                    self::f('notes', 'ملاحظات', 'textarea'),
                ],
            ],
            'expenses' => [
                'title' => 'المصروفات', 'model' => Expense::class, 'icon' => 'fas fa-receipt',
                'roles' => $money, 'write_roles' => ['Admin', 'Accountant'],
                'search' => ['code', 'notes'], 'filters' => ['category' => Erp::expenseCategories()],
                'with' => ['driver', 'vehicle'],
                'columns' => ['code' => 'الكود', 'expense_date' => 'التاريخ', 'category' => 'الفئة', 'amount' => 'المبلغ', 'driver.name' => 'المندوب', 'vehicle.code' => 'المركبة', 'payment_method' => 'طريقة الدفع'],
                'fields' => [
                    self::f('expense_date', 'التاريخ', 'date', ['required' => true]),
                    self::f('category', 'الفئة', 'select', ['options' => Erp::expenseCategories()]),
                    self::f('amount', 'المبلغ', 'money', ['required' => true]),
                    self::f('driver_id', 'المندوب', 'relation', ['model' => Driver::class, 'display' => 'name']),
                    self::f('vehicle_id', 'المركبة', 'relation', ['model' => Vehicle::class, 'display' => 'plate_number']),
                    self::f('payment_method', 'طريقة الدفع', 'select', ['options' => Erp::paymentMethods()]),
                    self::f('notes', 'ملاحظات', 'textarea'),
                ],
            ],
            'vehicles' => [
                'title' => 'المركبات', 'model' => Vehicle::class, 'icon' => 'fas fa-truck',
                'roles' => $staff, 'write_roles' => $ops, 'search' => ['code', 'plate_number'], 'filters' => [],
                'with' => ['driver'],
                'columns' => ['code' => 'الكود', 'plate_number' => 'رقم اللوحة', 'driver.name' => 'المندوب', 'fuel_cost' => 'البنزين', 'maintenance_cost' => 'الصيانة', 'insurance_cost' => 'التأمين', 'odometer' => 'العداد', 'status' => 'الحالة'],
                'fields' => [
                    self::f('plate_number', 'رقم اللوحة', 'text', ['required' => true]),
                    self::f('driver_id', 'المندوب', 'relation', ['model' => Driver::class, 'display' => 'name']),
                    self::f('fuel_cost', 'تكلفة البنزين', 'money'),
                    self::f('maintenance_cost', 'الصيانة', 'money'),
                    self::f('insurance_cost', 'التأمين', 'money'),
                    self::f('odometer', 'عداد الكيلومتر', 'number'),
                    self::f('status', 'الحالة', 'select', ['options' => ['active' => 'نشطة', 'maintenance' => 'صيانة', 'inactive' => 'غير نشطة']]),
                ],
            ],
            'zones' => [
                'title' => 'المناطق', 'model' => Zone::class, 'icon' => 'fas fa-map-marker-alt',
                'roles' => $staff, 'write_roles' => ['Admin', 'Manager'],
                'search' => ['code', 'emirate', 'sector', 'district'], 'filters' => [],
                'columns' => ['code' => 'الكود', 'emirate' => 'الإمارة', 'sector' => 'القطاع', 'district' => 'الحي', 'delivery_fee' => 'رسوم التوصيل', 'is_active' => 'نشطة'],
                'fields' => [
                    self::f('code', 'كود المنطقة', 'text', ['required' => true]),
                    self::f('emirate', 'الإمارة', 'text', ['required' => true]),
                    self::f('sector', 'القطاع'),
                    self::f('district', 'اسم الحي', 'text', ['required' => true]),
                    self::f('description', 'وصف مختصر', 'textarea'),
                    self::f('delivery_fee', 'رسوم التوصيل', 'money'),
                    self::f('return_fee', 'رسوم المرتجع', 'money'),
                    self::f('is_active', 'نشطة', 'boolean'),
                ],
            ],
            'settlements' => [
                'title' => 'تسويات التجار', 'model' => MerchantSettlement::class, 'icon' => 'fas fa-hand-holding-usd',
                'roles' => $money, 'write_roles' => ['Admin', 'Accountant'],
                'search' => ['code'], 'filters' => [], 'with' => ['merchant'],
                'columns' => ['code' => 'الكود', 'settlement_date' => 'التاريخ', 'merchant.name' => 'التاجر', 'orders_count' => 'طلبات', 'collected_total' => 'المحصّل', 'commission_total' => 'العمولة', 'net_amount' => 'الصافي', 'status' => 'الحالة'],
                'fields' => [
                    self::f('settlement_date', 'التاريخ', 'date', ['required' => true]),
                    self::f('merchant_id', 'التاجر', 'relation', ['model' => Merchant::class, 'display' => 'name', 'required' => true]),
                    self::f('notes', 'ملاحظات', 'textarea'),
                ],
                'readonly_create' => true,
            ],
            'users' => [
                'title' => 'المستخدمون', 'model' => User::class, 'icon' => 'fas fa-users',
                'roles' => ['Admin'], 'write_roles' => ['Admin'],
                'search' => ['code', 'name', 'email', 'phone'], 'filters' => [],
                'columns' => ['code' => 'الكود', 'name' => 'الاسم', 'email' => 'البريد', 'phone' => 'الهاتف', 'is_active' => 'نشط', 'last_login_at' => 'آخر دخول'],
                'fields' => [
                    self::f('name', 'الاسم', 'text', ['required' => true]),
                    self::f('email', 'البريد الإلكتروني', 'email', ['required' => true]),
                    self::f('phone', 'الهاتف'),
                    self::f('password', 'كلمة المرور', 'password'),
                    self::f('role', 'الدور', 'select', ['options' => Erp::roles()]),
                    self::f('driver_id', 'المندوب المرتبط', 'relation', ['model' => Driver::class, 'display' => 'name']),
                    self::f('is_active', 'نشط', 'boolean'),
                ],
            ],
            'audit-log' => [
                'title' => 'سجل العمليات', 'model' => AuditLog::class, 'icon' => 'fas fa-clipboard-list',
                'roles' => ['Admin', 'Manager'], 'write_roles' => [],
                'search' => ['code', 'action', 'module', 'reference_code'], 'filters' => [],
                'with' => ['user'],
                'columns' => ['code' => 'الكود', 'user.name' => 'المستخدم', 'action' => 'الإجراء', 'module' => 'القسم', 'reference_code' => 'المرجع', 'old_value' => 'القيمة القديمة', 'new_value' => 'القيمة الجديدة', 'created_at' => 'الوقت'],
                'fields' => [],
                'readonly' => true,
            ],
            'alerts' => [
                'title' => 'التنبيهات', 'model' => Alert::class, 'icon' => 'fas fa-bell',
                'roles' => $staff, 'write_roles' => $ops,
                'search' => ['code', 'message', 'reference_code'],
                'filters' => ['status' => ['open' => 'مفتوح', 'closed' => 'مغلق'], 'severity' => ['critical' => 'حرجة', 'high' => 'عالية', 'medium' => 'متوسطة', 'low' => 'منخفضة']],
                'columns' => ['code' => 'الكود', 'alert_date' => 'التاريخ', 'type' => 'النوع', 'source' => 'المصدر', 'reference_code' => 'المرجع', 'severity' => 'الخطورة', 'message' => 'الرسالة', 'financial_impact' => 'التأثير المالي', 'status' => 'الحالة'],
                'fields' => [
                    self::f('alert_date', 'التاريخ', 'date', ['required' => true]),
                    self::f('type', 'النوع', 'text', ['required' => true]),
                    self::f('source', 'المصدر'),
                    self::f('reference_code', 'الكود المرجعي'),
                    self::f('severity', 'درجة الخطورة', 'select', ['options' => ['critical' => 'حرجة', 'high' => 'عالية', 'medium' => 'متوسطة', 'low' => 'منخفضة']]),
                    self::f('message', 'الرسالة', 'textarea', ['required' => true]),
                    self::f('financial_impact', 'التأثير المالي', 'money'),
                    self::f('status', 'الحالة', 'select', ['options' => ['open' => 'مفتوح', 'closed' => 'مغلق']]),
                    self::f('required_action', 'الإجراء المطلوب'),
                ],
            ],
            'settings' => [
                'title' => 'الإعدادات', 'model' => Setting::class, 'icon' => 'fas fa-cogs',
                'roles' => ['Admin'], 'write_roles' => ['Admin'],
                'search' => ['key', 'label', 'group'], 'filters' => [],
                'columns' => ['key' => 'المفتاح', 'label' => 'الاسم', 'value' => 'القيمة', 'group' => 'المجموعة'],
                'fields' => [
                    self::f('key', 'المفتاح', 'text', ['required' => true]),
                    self::f('label', 'الاسم'),
                    self::f('value', 'القيمة'),
                    self::f('group', 'المجموعة'),
                ],
            ],
        ];
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
