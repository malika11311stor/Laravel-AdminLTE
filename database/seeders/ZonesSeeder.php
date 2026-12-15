<?php
namespace Database\Seeders;
use App\Models\Zone;
use Illuminate\Database\Seeder;
class ZonesSeeder extends Seeder {
    public function run(): void {
        $path = database_path('seeders/data/zones.json');
        $zones = json_decode(file_get_contents($path), true);
        foreach ($zones as $zone) {
            Zone::updateOrCreate(['code' => $zone['code']], [
                'emirate' => $zone['emirate'],
                'sector' => $zone['sector'] ?? null,
                'district' => $zone['district'],
                'description' => $zone['description'] ?? null,
                'is_active' => true,
            ]);
        }
    }
}
