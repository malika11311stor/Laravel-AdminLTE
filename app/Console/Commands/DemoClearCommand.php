<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class DemoClearCommand extends Command {
    protected $signature = 'demo:clear';
    protected $description = 'Delete demo data only, preserving real records';
    public function handle(): int {
        $tables = ['order_status_histories','returns','transfers','treasury_transactions','expenses','alerts','audit_logs','orders','merchant_settlements','vehicles','drivers','merchants','users'];
        $total = 0;
        DB::transaction(function () use ($tables, &$total) {
            foreach ($tables as $table) {
                if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'is_demo')) {
                    $deleted = DB::table($table)->where('is_demo', 1)->delete();
                    $total += $deleted;
                    $this->line("{$table}: {$deleted}");
                }
            }
        });
        $this->info("Deleted {$total} demo records.");
        return self::SUCCESS;
    }
}
