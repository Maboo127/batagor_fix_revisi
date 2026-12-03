<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BusinessSettingSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Bypass Vite manifest requirement in feature tests (no build needed)
        $this->withoutVite();

        $this->seed(RoleAndUserSeeder::class);
        $this->seed(BusinessSettingSeeder::class);
    }

    public function test_public_registration_route_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_guests_are_redirected_to_respective_login_pages(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('owner.dashboard'))->assertRedirect(route('owner.login'));
    }

    public function test_admin_can_login_with_username_and_access_admin_dashboard_only(): void
    {
        $response = $this->post(route('admin.login.submit'), [
            'identity' => 'admin',
            'password' => 'Admin@Ops#6253',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('owner.dashboard'))->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login',
            'role_name' => Role::ADMIN,
        ]);
    }

    public function test_owner_can_login_and_access_owner_dashboard(): void
    {
        $response = $this->post(route('owner.login.submit'), [
            'identity' => '1001@pakno.internal',
            'password' => 'PakNo@Pemilik#8471',
        ]);

        $response->assertRedirect(route('owner.dashboard'));
        $this->assertAuthenticated();

        $this->get(route('owner.dashboard'))->assertOk();
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_cannot_login_through_owner_portal_and_owner_cannot_login_through_admin_portal(): void
    {
        $this->post(route('owner.login.submit'), [
            'identity' => 'admin',
            'password' => 'Admin@Ops#6253',
        ])->assertSessionHasErrors('identity');
        $this->assertGuest();

        $this->post(route('admin.login.submit'), [
            'identity' => 'pakno',
            'password' => 'PakNo@Pemilik#8471',
        ])->assertSessionHasErrors('identity');
        $this->assertGuest();
    }

    public function test_inactive_admin_cannot_login_or_keep_access(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $admin->update(['is_active' => false]);

        $this->post(route('admin.login.submit'), [
            'identity' => 'admin',
            'password' => 'Admin@Ops#6253',
        ])->assertSessionHasErrors('identity');
        $this->assertGuest();
    }

    public function test_internal_user_can_reset_password_with_valid_token(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $token = Password::broker()->createToken($admin);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'NewSecurePass123!',
            'password_confirmation' => 'NewSecurePass123!',
        ]);

        $response->assertRedirect(route('admin.login'));
        $admin->refresh();
        $this->assertTrue(Hash::check('NewSecurePass123!', $admin->password));
        $this->assertTrue(AuditLog::query()->where('action', 'auth.password_reset')->exists());
    }
}
