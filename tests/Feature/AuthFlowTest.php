<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users as AdminUsers;
use App\Models\User;
use App\Models\AccountAudit;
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

    public function test_only_an_admin_can_open_account_management(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);
        $this->assertAuthenticatedAs($user);

        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_admin_can_change_roles_and_the_action_is_audited(): void
    {
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $user = User::factory()->create();
        $this->withSession(['account_session_version' => $admin->session_version])->actingAs($admin);

        Livewire::test(AdminUsers::class)
            ->call('toggleRole', $user->id, 'dis');

        $this->assertTrue($user->fresh()->hasRole('dis'));
        $this->assertDatabaseHas('account_audits', [
            'actor_id' => $admin->id,
            'subject_id' => $user->id,
            'action' => 'role.dis.granted',
        ]);
    }

    public function test_last_active_admin_cannot_be_suspended_or_demoted(): void
    {
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $this->withSession(['account_session_version' => $admin->session_version])->actingAs($admin);

        Livewire::test(AdminUsers::class)
            ->call('toggleActive', $admin->id)
            ->assertHasErrors('account')
            ->call('toggleRole', $admin->id, 'admin')
            ->assertHasErrors('account');

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_admin_reset_requires_a_new_password_and_invalidates_old_session_version(): void
    {
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $user = User::factory()->create(['password' => 'old-secure-password']);
        $oldVersion = $user->session_version;
        $this->withSession(['account_session_version' => $admin->session_version])->actingAs($admin);

        $component = Livewire::test(AdminUsers::class)->call('resetPassword', $user->id);
        $temporaryPassword = $component->get('temporaryPassword');
        $user = $user->fresh();

        $this->assertNotEmpty($temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
        $this->assertTrue($user->must_change_password);
        $this->assertSame($oldVersion + 1, $user->session_version);
        $this->assertDatabaseHas('account_audits', [
            'subject_id' => $user->id,
            'action' => 'password.reset',
        ]);

        $this->withSession(['account_session_version' => $oldVersion])
            ->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_suspending_and_reactivating_keeps_audit_history_and_old_session_blocked(): void
    {
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $user = User::factory()->create();
        $oldVersion = $user->session_version;
        $this->withSession(['account_session_version' => $admin->session_version])->actingAs($admin);

        Livewire::test(AdminUsers::class)->call('toggleActive', $user->id);
        $this->assertFalse($user->fresh()->is_active);

        Livewire::test(AdminUsers::class)->call('toggleActive', $user->id);
        $this->assertTrue($user->fresh()->is_active);
        $this->assertSame(2, AccountAudit::query()->where('subject_id', $user->id)->count());

        $this->withSession(['account_session_version' => $oldVersion])
            ->actingAs($user->fresh())
            ->get('/dashboard')
            ->assertRedirect(route('login'));
    }
}
