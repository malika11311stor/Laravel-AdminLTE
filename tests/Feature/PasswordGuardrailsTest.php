<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class PasswordGuardrailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    public function test_seeder_fails_without_explicit_admin_password(): void
    {
        $originalServer = $_SERVER['ADMIN_PASSWORD'] ?? null;
        $originalEnv = $_ENV['ADMIN_PASSWORD'] ?? null;
        $originalPutenv = getenv('ADMIN_PASSWORD');
        $_SERVER['ADMIN_PASSWORD'] = '';
        $_ENV['ADMIN_PASSWORD'] = '';
        putenv('ADMIN_PASSWORD=');
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessageMatches('/ADMIN_PASSWORD is required/');
            (new RolesAndAdminSeeder)->run();
        } finally {
            // Restore every source exactly, or later tests lose the password.
            if ($originalServer === null) { unset($_SERVER['ADMIN_PASSWORD']); } else { $_SERVER['ADMIN_PASSWORD'] = $originalServer; }
            if ($originalEnv === null) { unset($_ENV['ADMIN_PASSWORD']); } else { $_ENV['ADMIN_PASSWORD'] = $originalEnv; }
            if ($originalPutenv === false) { putenv('ADMIN_PASSWORD'); } else { putenv('ADMIN_PASSWORD='.$originalPutenv); }
        }
    }

    public function test_creating_user_with_blank_password_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post('/erp/users', [
                'name' => 'مستخدم جديد',
                'email' => 'new-user@example.com',
                'password' => '',
                'role' => 'Ops',
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'new-user@example.com']);
    }

    public function test_editing_user_with_blank_password_keeps_current_password(): void
    {
        $user = User::create([
            'name' => 'مستخدم قائم',
            'email' => 'existing@example.com',
            'password' => Hash::make('original-secret'),
            'is_active' => true,
        ]);
        $hashBefore = $user->password;

        $this->actingAs($this->admin())
            ->put('/erp/users/'.$user->id, [
                'name' => 'مستخدم قائم (معدّل)',
                'email' => 'existing@example.com',
                'password' => '',
                'role' => 'Ops',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($hashBefore, $user->fresh()->password);
        $this->assertTrue(Hash::check('original-secret', $user->fresh()->password));
    }
}
