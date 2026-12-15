<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Accounting records must never vanish silently with their merchant.
 * Existing installs created merchant foreign keys with cascade/null-on-delete;
 * switch every merchant reference to restrict so the database itself refuses
 * to delete a merchant that still has orders, settlements, returns,
 * transfers or treasury entries. Deactivate the merchant instead.
 */
return new class extends Migration
{
    /** @var array<string, bool> table => merchant_id is nullable */
    private array $tables = [
        'orders' => false,
        'merchant_settlements' => false,
        'returns' => true,
        'transfers' => true,
        'treasury_transactions' => true,
    ];

    public function up(): void
    {
        foreach ($this->tables as $table => $nullable) {
            Schema::table($table, function (Blueprint $blueprint) use ($nullable) {
                $blueprint->dropForeign(['merchant_id']);
                $foreign = $blueprint->foreign('merchant_id')->references('id')->on('merchants');
                if ($nullable) {
                    // Column stays nullable; only the delete rule changes.
                }
                $foreign->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table => $nullable) {
            Schema::table($table, function (Blueprint $blueprint) use ($nullable) {
                $blueprint->dropForeign(['merchant_id']);
                $foreign = $blueprint->foreign('merchant_id')->references('id')->on('merchants');
                if ($nullable) {
                    $foreign->nullOnDelete();
                } else {
                    $foreign->cascadeOnDelete();
                }
            });
        }
    }
};
