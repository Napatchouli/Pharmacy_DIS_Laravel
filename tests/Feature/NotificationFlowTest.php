<?php

namespace Tests\Feature;

use App\Livewire\Cases\Create as CreateCase;
use App\Livewire\Cases\Show as CaseShow;
use App\Livewire\Notifications\Index as NotificationIndex;
use App\Models\CaseNotification;
use App\Models\ConsultationCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_question_notifies_active_dis_only_without_copying_private_content(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);
        Livewire::test(CreateCase::class)
            ->set('subject', 'Private synthetic subject')
            ->set('question', 'Private synthetic question')
            ->call('submit')
            ->assertRedirect();

        $notification = CaseNotification::query()->firstOrFail();
        $this->assertSame($dis->id, $notification->recipient_id);
        $this->assertSame('new_question', $notification->event);
        $this->assertSame(1, CaseNotification::query()->count());
        $this->assertDatabaseMissing('case_notifications', ['recipient_id' => $admin->id]);
        $this->assertDatabaseMissing('case_notifications', ['event' => 'Private synthetic question']);
    }

    public function test_assignment_and_approved_answer_notify_the_correct_current_recipients(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'subject' => 'หัวเรื่องคำถามใหม่ของผู้รับบริการ',
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->call('accept')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('case_notifications', [
            'recipient_id' => $dis->id,
            'consultation_case_id' => $case->id,
            'event' => 'assignment',
        ]);

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'Synthetic approved answer')
            ->call('approveAnswer')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('case_notifications', [
            'recipient_id' => $requester->id,
            'consultation_case_id' => $case->id,
            'event' => 'answer',
        ]);
    }

    public function test_notification_list_is_scoped_again_after_dis_role_revocation_and_open_marks_read(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id]);
        CaseNotification::create([
            'recipient_id' => $dis->id,
            'consultation_case_id' => $case->id,
            'event' => 'new_question',
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(NotificationIndex::class)
            ->assertSee($case->subject)
            ->assertSee('มีคำถามใหม่ในคิวทีม DIS')
            ->assertSee('dis-primary-button', false)
            ->assertSee('เปิดเคส')
            ->call('open', CaseNotification::query()->firstOrFail()->id)
            ->assertRedirect(route('cases.show', ['case' => $case->id]));
        $this->assertNotNull(CaseNotification::query()->firstOrFail()->read_at);

        $dis->update(['roles' => ['requester']]);
        Livewire::test(NotificationIndex::class)
            ->assertDontSee('มีคำถามใหม่ในคิวทีม DIS');
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertForbidden();
    }

    public function test_notification_page_uses_current_subject_and_event_as_secondary_copy(): void
    {
        $user = User::factory()->create();
        $case = ConsultationCase::factory()->create([
            'requester_id' => $user->id,
            'subject' => 'หัวเรื่องที่ยาวพอสำหรับการอ่านในรายการแจ้งเตือน',
        ]);
        CaseNotification::create([
            'recipient_id' => $user->id,
            'consultation_case_id' => $case->id,
            'event' => 'answer',
        ]);
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        Livewire::test(NotificationIndex::class)
            ->assertSee($case->subject)
            ->assertSee('มีคำตอบกลับในเคสของคุณ')
            ->assertSee('dis-primary-button', false)
            ->assertSee('เปิดเคส');
    }

    public function test_suspended_recipient_cannot_render_old_notifications(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id]);
        CaseNotification::create([
            'recipient_id' => $dis->id,
            'consultation_case_id' => $case->id,
            'event' => 'new_question',
        ]);
        $dis->update(['is_active' => false]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(NotificationIndex::class)->assertForbidden();
    }

    public function test_admin_without_dis_cannot_see_a_team_notification_for_another_users_case(): void
    {
        $requester = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id]);
        CaseNotification::create([
            'recipient_id' => $admin->id,
            'consultation_case_id' => $case->id,
            'event' => 'new_question',
        ]);

        $this->actingAs($admin)->withSession(['account_session_version' => $admin->session_version]);
        Livewire::test(NotificationIndex::class)
            ->assertDontSee('มีคำถามใหม่ในคิวทีม DIS')
            ->assertDontSee($case->subject);
    }
}
