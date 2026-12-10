<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users as AdminUsers;
use App\Livewire\Auth\ChangePassword;
use App\Livewire\Auth\Register;
use App\Livewire\Cases\Create as CreateCase;
use App\Livewire\Notifications\Index as NotificationIndex;
use App\Models\CaseNotification;
use App\Models\ConsultationCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ToastCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_register_and_case_create_redirects_flash_success_toasts(): void
    {
        Livewire::test(Register::class)
            ->set('username', 'toast-register-user')
            ->set('display_name', 'Toast Register User')
            ->set('position', 'student')
            ->set('password', 'secure-password')
            ->set('password_confirmation', 'secure-password')
            ->call('register')
            ->assertRedirect(route('home'));

        $this->assertSame('success', session('dis_toast.type'));

        $user = User::query()->where('username', 'toast-register-user')->firstOrFail();
        session()->forget('dis_toast');
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        Livewire::test(CreateCase::class)
            ->set('subject', 'Toast coverage subject')
            ->set('question', 'Toast coverage question')
            ->call('submit')
            ->assertRedirect();

        $this->assertSame('success', session('dis_toast.type'));
    }

    public function test_validation_failures_dispatch_error_toast_and_focus_target(): void
    {
        Livewire::test(Register::class)
            ->call('register')
            ->assertHasErrors(['username', 'display_name', 'position', 'password'])
            ->assertDispatched('dis-toast')
            ->assertDispatched('dis-focus-validation');

        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        Livewire::test(CreateCase::class)
            ->call('submit')
            ->assertHasErrors(['subject', 'question'])
            ->assertDispatched('dis-toast')
            ->assertDispatched('dis-focus-validation');
    }

    public function test_forced_password_and_notification_redirects_flash_success_toasts(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        Livewire::test(ChangePassword::class)
            ->set('password', 'new-secure-password')
            ->set('password_confirmation', 'new-secure-password')
            ->call('save')
            ->assertRedirect(route('home'));

        $this->assertSame('success', session('dis_toast.type'));

        $case = ConsultationCase::factory()->create(['requester_id' => $user->id]);
        $notification = CaseNotification::create([
            'recipient_id' => $user->id,
            'consultation_case_id' => $case->id,
            'event' => 'new_question',
        ]);
        session()->forget('dis_toast');

        Livewire::test(NotificationIndex::class)
            ->call('open', $notification->id)
            ->assertRedirect(route('cases.show', ['case' => $case->id]));

        $this->assertSame('success', session('dis_toast.type'));
    }

    public function test_admin_mutations_dispatch_success_and_controlled_failure_toasts(): void
    {
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $target = User::factory()->create();
        $this->actingAs($admin)->withSession(['account_session_version' => $admin->session_version]);

        Livewire::test(AdminUsers::class)
            ->call('toggleActive', $target->id)
            ->assertDispatched('dis-toast');

        Livewire::test(AdminUsers::class)
            ->call('toggleRole', $target->id, 'dis')
            ->assertDispatched('dis-toast');

        Livewire::test(AdminUsers::class)
            ->call('resetPassword', $target->id)
            ->assertDispatched('dis-toast');

        Livewire::test(AdminUsers::class)
            ->call('toggleActive', $admin->id)
            ->assertHasErrors('account')
            ->assertDispatched('dis-toast');
    }
}
