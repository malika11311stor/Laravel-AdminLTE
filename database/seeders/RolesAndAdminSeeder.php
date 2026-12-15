<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
class RolesAndAdminSeeder extends Seeder {
    public function run(): void {
        foreach (['Admin','Accountant','Ops','Manager','Driver'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $admin = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@example.com')],
            ['name' => env('ADMIN_NAME', 'المدير العام'), 'password' => Hash::make(env('ADMIN_PASSWORD', 'password')), 'is_active' => true, 'code' => 'USR-0001']
        );
        $admin->syncRoles(['Admin']);
    }
}
