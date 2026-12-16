<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;
class RolesAndAdminSeeder extends Seeder {
    public function run(): void {
        $password = env('ADMIN_PASSWORD');
        if (!is_string($password) || trim($password) === '') {
            throw new RuntimeException('ADMIN_PASSWORD is required: set an explicit admin password in .env before seeding. There is no default password.');
        }
        foreach (['Admin','Accountant','Ops','Manager','Driver'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $admin = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@example.com')],
            ['name' => env('ADMIN_NAME', 'المدير العام'), 'password' => Hash::make($password), 'is_active' => true, 'code' => 'USR-0001']
        );
        $admin->syncRoles(['Admin']);
    }
}
