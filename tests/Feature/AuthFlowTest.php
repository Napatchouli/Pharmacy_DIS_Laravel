<?php

namespace Tests\Feature;

use App\Models\User;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Livewire\Livewire;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_pages_are_available(): void
    {
        $this->get('/login')->assertOk()->assertSee('ยินดีต้อนรับกลับ');
        $this->get('/register')->assertOk()->assertSee('เข้าร่วมพื้นที่ DIS');
    }

    public function test_install_command_creates_admin_without_exposing_password(): void
    {
        $this->artisan('dis:install-admin', [
            '--username' => 'Admin',
            '--password' => 'a-secure-admin-password',
            '--display-name' => 'DIS Admin',
        ])->assertExitCode(0);

        $admin = User::query()->where('username', 'Admin')->firstOrFail();
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue(Hash::check('a-secure-admin-password', $admin->password));
    }

    public function test_inactive_accounts_cannot_authenticate(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->assertFalse(Auth::attempt([
            'username' => $user->username,
            'password' => 'password',
            'is_active' => true,
        ]));
        $this->assertGuest();
    }

    public function test_user_can_register_and_is_logged_in(): void
    {
        Livewire::test(Register::class)
            ->set('username', 'ward-user')
            ->set('display_name', 'Ward User')
            ->set('organization', 'โรงพยาบาลตัวอย่าง')
            ->set('password', 'a-secure-user-password')
            ->set('password_confirmation', 'a-secure-user-password')
            ->call('register')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs(User::query()->where('username', 'ward-user')->first());
    }

    public function test_user_can_log_in_through_livewire(): void
    {
        $user = User::factory()->create(['password' => 'a-secure-user-password']);

        Livewire::test(Login::class)
            ->set('username', $user->username)
            ->set('password', 'a-secure-user-password')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}
