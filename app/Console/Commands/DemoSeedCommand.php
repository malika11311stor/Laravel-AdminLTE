<?php
namespace App\Console\Commands;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Console\Command;
class DemoSeedCommand extends Command {
    protected $signature = 'demo:seed {count=5000}';
    protected $description = 'Generate demo shipments and related demo data';
    public function handle(): int {
        $seeded = (new DemoDataSeeder())->run((int) $this->argument('count'));
        if (!$seeded) {
            $this->warn('Demo data already exists; nothing was generated. Run demo:clear first to regenerate.');
            return self::SUCCESS;
        }
        $this->info('Demo data generated.');
        return self::SUCCESS;
    }
}
