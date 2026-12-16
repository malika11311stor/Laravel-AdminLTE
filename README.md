# نظام إدارة التوصيل — Delivery ERP (Laravel + AdminLTE)

تطبيق Laravel عربي RTL كامل لإدارة شركة توصيل (COD) في الإمارات، مبني من ملف `Delivery_ERP_System_2026.xlsx`.

## الإصدارات المستخدمة (تم التحقق 2026-12-15)
- PHP 8.3.6 (أحدث مدعوم على Ubuntu 24.04) — يتطلب PHP ^8.3
- Laravel Framework v13.46.0
- jeroennoten/laravel-adminlte v4.1.0 (AdminLTE 4 / Bootstrap 5.3, RTL مدمج)
- spatie/laravel-permission 8.6.1
- maatwebsite/excel 4.0.7
- Chart.js 4.6.3 (CDN)
- Composer 2.11.4

## التشغيل محليًا
```bash
composer install
cp .env.example .env
php artisan key:generate
# عيّن ADMIN_PASSWORD في .env (مطلوبة — لا توجد كلمة مرور افتراضية والـ seed يفشل بدونها)
# SQLite افتراضيًا؛ أو عدّل DB_* في .env لـ MySQL
php artisan migrate --seed
php artisan serve
```
أصول AdminLTE المنشورة (`public/vendor`) ليست في الريبو؛ تُنشر عند التثبيت بـ `php artisan adminlte:install --only=assets --force` لو لم تكن موجودة.
افتح http://127.0.0.1:8000 وسجّل الدخول ببريد الأدمن (`ADMIN_EMAIL`، افتراضيًا `admin@example.com`) وكلمة المرور التي عيّنتها في `ADMIN_PASSWORD`.

النظام يبدأ فاضيًا ونظيفًا للشغل الحقيقي، مع 206 منطقة إمارات و5 أدوار (Admin/Accountant/Ops/Manager/Driver) وإعدادات افتراضية.

## الحسابات والدخول
التسجيل الذاتي واستعادة كلمة المرور معطّلان قصدًا: نظام داخلي، والأدمن ينشئ الحسابات من قسم المستخدمين. روابطهما مخفية من صفحة الدخول.

## بيانات التجربة
```bash
php artisan demo:seed 5000   # توليد 5000 شحنة تجريبية + تجار/مناديب/مركبات/خزنة/مرتجعات/مصروفات (كل تشغيل يضيف دفعة جديدة بأكواد غير متعارضة، وdemo:clear يمسح كل الدفعات)
php artisan demo:clear       # مسح بيانات التجربة فقط دون مساس بالبيانات الحقيقية
```
أو من أزرار لوحة التحكم (Admin فقط).

## الأقسام
لوحة تحكم برسوم بيانية، طلبات، تجار، مناديب، خزنة، تحويلات بنكية، تسويات تجار، مرتجعات، مصروفات، مركبات، مناطق، تنبيهات، مستخدمون، سجل عمليات، إعدادات.
كل قسم: بحث + تصفية + ترقيم صفحات + إضافة/تعديل/حذف + تصدير Excel. استيراد Excel/CSV للتجار والمناديب والطلبات.

### عناوين أعمدة الاستيراد
- التجار: `name,phone,email,address,commission_type,commission_value,bank_name,iban`
- المناديب: `name,phone,emirates_id,commission_per_delivery,zone_id`
- الطلبات: `merchant_code,driver_code,zone_code,customer_name,customer_phone,customer_address,order_date,order_value,delivery_fee,payment_method,status,notes`
  (بديلًا عن الأكواد يمكن استخدام `merchant_id,driver_id,zone_id`)

## الحسابات
- كل الحسابات المالية عشرية دقيقة (bcmath عبر `App\Support\Money`)، ممنوع float في مسارات الفلوس. سياسة التقريب: المبالغ تُحفظ بخانتين عشريتين (فلس)، وأي نتيجة وسيطة كعمولة النسبة تُقرَّب نصفًا لأعلى (half-up: 0.005 تصبح 0.01) مرة واحدة لحظة تثبيت المبلغ، والمجاميع والفروق بعدها دقيقة من غير إعادة تقريب.
- تحصيل COD يُسجَّل في الخزنة عند التسليم مرة واحدة فقط، داخل transaction، ومحمي بمفتاح منع تكرار فريد في قاعدة البيانات (`dedupe_key`) فالطلب المتزامن أو المكرر يرجع القيد الموجود بدل إنشاء قيد ثانٍ. تحويل وقيد خزنة تسوية التاجر لهما مفتاح مماثل لكل تسوية.
- عمولة التاجر (نسبة/ثابت) وعمولة المندوب تُحسب وتُحفظ على الطلب وقت التسليم.
- تسوية التاجر: صافي = المحصّل − رسوم التوصيل − عمولة التاجر، مع قفل الصفوف لمنع التسوية المزدوجة، وتسجيل تحويل + قيد خزنة.

## الاختبارات
```bash
php artisan test
```

## الإنتاج
`APP_ENV=production`، `APP_DEBUG=false`، MySQL، تشغيل queue worker وscheduler، نسخ احتياطي دوري لقاعدة البيانات، وتغيير بيانات الأدمن الافتراضية.
