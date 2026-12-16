<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Financial duplicate guard (FleetCore MVP, financial guardrails slice).
 *
 * Adds a nullable unique dedupe_key to treasury_transactions and transfers.
 * System-generated money entries carry a deterministic key
 * (cash_collection:order:{id}, merchant_settlement:{id}), so a concurrent
 * or repeated request cannot create a second entry: the database rejects
 * it and the service returns the existing row. Manual entries keep a NULL
 * key; unique indexes on SQLite/MySQL/PostgreSQL allow many NULLs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treasury_transactions', function (Blueprint $table) {
            $table->string('dedupe_key')->nullable()->unique();
        });
        Schema::table('transfers', function (Blueprint $table) {
            $table->string('dedupe_key')->nullable()->unique();
        });

        // Backfill existing COD collections. If historical duplicates exist
        // for one order, only the first gets the key; the rest stay NULL so
        // no data is deleted and the unique index still applies going forward.
        $seen = [];
        DB::table('treasury_transactions')
            ->where('category', 'cash_collection')
            ->whereNotNull('order_id')
            ->orderBy('id')
            ->select(['id', 'order_id'])
            ->chunkById(500, function ($rows) use (&$seen) {
                foreach ($rows as $row) {
                    if (isset($seen[$row->order_id])) {
                        continue;
                    }
                    $seen[$row->order_id] = true;
                    DB::table('treasury_transactions')
                        ->where('id', $row->id)
                        ->update(['dedupe_key' => 'cash_collection:order:' . $row->order_id]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('treasury_transactions', function (Blueprint $table) {
            $table->dropUnique(['dedupe_key']);
            $table->dropColumn('dedupe_key');
        });
        Schema::table('transfers', function (Blueprint $table) {
            $table->dropUnique(['dedupe_key']);
            $table->dropColumn('dedupe_key');
        });
    }
};
