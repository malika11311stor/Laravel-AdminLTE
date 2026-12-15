<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('code')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->boolean('is_demo')->default(false)->index();
        });

        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('emirate');
            $table->string('sector')->nullable();
            $table->string('district');
            $table->text('description')->nullable();
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('return_fee', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
            $table->index(['emirate', 'district']);
        });

        Schema::create('merchants', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('business_type')->nullable();
            $table->string('commission_type')->default('percent');
            $table->decimal('commission_value', 10, 2)->default(0);
            $table->string('settlement_cycle')->default('weekly');
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('vehicle_type')->nullable();
            $table->decimal('commission_per_delivery', 10, 2)->default(0);
            $table->decimal('commission_amount', 14, 2)->default(0);
            $table->decimal('advances', 14, 2)->default(0);
            $table->string('status')->default('active');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('plate_number');
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('fuel_cost', 12, 2)->default(0);
            $table->decimal('maintenance_cost', 12, 2)->default(0);
            $table->decimal('insurance_cost', 12, 2)->default(0);
            $table->unsignedBigInteger('odometer')->default(0);
            $table->string('status')->default('active');
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('merchant_settlements', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('merchant_id')->constrained()->restrictOnDelete();
            $table->date('settlement_date');
            $table->unsignedInteger('orders_count')->default(0);
            $table->decimal('collected_total', 14, 2)->default(0);
            $table->decimal('delivery_fees_total', 14, 2)->default(0);
            $table->decimal('commission_total', 14, 2)->default(0);
            $table->decimal('net_amount', 14, 2)->default(0);
            $table->string('status')->default('completed');
            $table->text('notes')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->date('order_date');
            $table->foreignId('merchant_id')->constrained()->restrictOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address')->nullable();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('order_value', 14, 2)->default(0);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->string('payment_method')->default('cash');
            $table->string('status')->default('new');
            $table->unsignedInteger('attempts')->default(0);
            $table->decimal('collected_amount', 14, 2)->default(0);
            $table->string('transfer_status')->nullable();
            $table->string('return_status')->nullable();
            $table->decimal('merchant_commission_amount', 12, 2)->default(0);
            $table->decimal('driver_commission_amount', 12, 2)->default(0);
            $table->foreignId('settlement_id')->nullable()->constrained('merchant_settlements')->nullOnDelete();
            $table->timestamp('settled_at')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
            $table->index(['status', 'order_date']);
            $table->index(['merchant_id', 'status']);
            $table->index(['driver_id', 'status']);
            $table->index('customer_phone');
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('old_status')->nullable();
            $table->string('new_status');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('treasury_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->date('transaction_date');
            $table->string('type');
            $table->string('category');
            $table->decimal('amount', 14, 2);
            $table->string('payment_method')->default('cash');
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('merchant_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_account')->nullable();
            $table->string('to_account')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
            $table->index(['type', 'transaction_date']);
        });

        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->date('transfer_date');
            $table->string('transfer_time')->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_number')->nullable();
            $table->foreignId('merchant_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('from_account')->nullable();
            $table->string('to_account')->nullable();
            $table->string('bank')->nullable();
            $table->string('reference_number')->nullable();
            $table->string('status')->default('pending');
            $table->string('attachment_url')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('merchant_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason')->nullable();
            $table->string('current_location')->nullable();
            $table->string('status')->default('pending');
            $table->string('merchant_received')->default('waiting');
            $table->date('warehouse_date')->nullable();
            $table->date('driver_return_date')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->date('expense_date');
            $table->string('category');
            $table->decimal('amount', 14, 2);
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_method')->default('cash');
            $table->text('notes')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
            $table->index(['category', 'expense_date']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('module');
            $table->string('reference_code')->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->date('alert_date');
            $table->string('type');
            $table->string('source')->nullable();
            $table->string('reference_code')->nullable();
            $table->string('severity')->default('medium');
            $table->text('message');
            $table->decimal('financial_impact', 14, 2)->default(0);
            $table->string('status')->default('open');
            $table->string('required_action')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->default('general');
            $table->string('label')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('returns');
        Schema::dropIfExists('transfers');
        Schema::dropIfExists('treasury_transactions');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('merchant_settlements');
        Schema::dropIfExists('vehicles');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('driver_id');
        });
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('merchants');
        Schema::dropIfExists('zones');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['code', 'phone', 'is_active', 'last_login_at', 'is_demo']);
        });
    }
};
