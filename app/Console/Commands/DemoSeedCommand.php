<?php
namespace App\Console\Commands;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Console\Command;
class DemoSeedCommand extends Command {
    protected $signature = 'demo:seed {count=5000}';
    protected $description = 'Generate demo shipments and related demo data';
    public function handle(): int {
        (new DemoDataSeeder())->run((int) $this->argument('count'));
        $this->info('Demo data generated.');
        return self::SUCCESS;
    }
}
