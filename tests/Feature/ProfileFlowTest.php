<?php

namespace Tests\Feature;

use App\Livewire\Auth\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_requires_an_active_authenticated_user(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));

        $user = User::factory()->create();
        $response = $this->actingAs($user)
            ->withSession(['account_session_version' => $user->session_version])
            ->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get('/profile');
        $response
            ->assertOk()
            ->assertSee('โปรไฟล์ของฉัน')
            ->assertSee('เปลี่ยนรหัสผ่าน');
    }

    public function test_forced_password_accounts_are_kept_on_the_existing_change_password_flow(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        Livewire::test(Profile::class)
            ->assertRedirect(route('password.change'));
    }

    public function test_user_can_update_profile_and_standard_position_clears_other_detail(): void
    {
        $user = User::factory()->create([
            'display_name' => 'Old Name',
            'organization' => 'Old Organization',
            'position' => 'other',
            'position_other' => 'Researcher',
            'roles' => ['requester'],
        ]);
        $username = $user->username;

        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        Livewire::test(Profile::class)
            ->set('display_name', 'New Name')
            ->set('organization', 'New Organization')
            ->set('position', 'pharmacist')
            ->set('position_other', 'stale detail')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->assertDispatched('dis-toast');

        $updated = $user->fresh();
        $this->assertSame($username, $updated->username);
        $this->assertSame(['requester'], $updated->roles);
        $this->assertSame('New Name', $updated->display_name);
        $this->assertSame('New Organization', $updated->organization);
        $this->assertSame('pharmacist', $updated->position);
        $this->assertNull($updated->position_other);
    }

    public function test_legacy_user_without_position_can_save_profile_and_other_requires_detail(): void
    {
        $user = User::factory()->create(['position' => null, 'position_other' => null]);
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        Livewire::test(Profile::class)
            ->set('display_name', 'Legacy User')
            ->set('organization', 'Legacy Organization')
            ->set('position', null)
            ->set('position_other', null)
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertSame('Legacy User', $user->fresh()->display_name);
        $this->assertNull($user->fresh()->position);

        Livewire::test(Profile::class)
            ->set('position', 'other')
            ->set('position_other', '   ')
            ->call('saveProfile')
            ->assertHasErrors('position_other');
    }

    public function test_password_change_requires_current_password_and_matching_confirmation(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $this->withSession(['account_session_version' => $user->session_version])->actingAs($user);

        Livewire::test(Profile::class)
            ->set('current_password', 'wrong-password')
            ->set('new_password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('changePassword')
            ->assertHasErrors('current_password')
            ->assertDispatched('dis-toast');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));

        Livewire::test(Profile::class)
            ->set('current_password', 'old-password')
            ->set('new_password', 'new-password')
            ->set('password_confirmation', 'different-password')
            ->call('changePassword')
            ->assertHasErrors(['new_password' => 'same']);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_successful_password_change_preserves_current_session_and_invalidates_old_version(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password',
            'session_version' => 3,
        ]);
        $this->actingAs($user)->withSession(['account_session_version' => 3]);

        Livewire::test(Profile::class)
            ->set('current_password', 'old-password')
            ->set('new_password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('changePassword')
            ->assertHasNoErrors()
            ->assertDispatched('dis-toast');

        $updated = $user->fresh();
        $this->assertTrue(Hash::check('new-password', $updated->password));
        $this->assertFalse(Hash::check('old-password', $updated->password));
        $this->assertSame(4, $updated->session_version);
        $this->assertSame(4, session('account_session_version'));
        $this->assertTrue(Auth::check());
        $this->get('/profile')->assertOk();

        $this->withSession(['account_session_version' => 3])
            ->actingAs($updated)
            ->get('/home')
            ->assertRedirect(route('login'));
    }
}
