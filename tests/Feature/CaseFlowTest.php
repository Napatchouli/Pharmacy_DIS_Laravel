<?php

namespace Tests\Feature;

use App\Livewire\Cases\Create as CreateCase;
use App\Livewire\Cases\Index as CaseIndex;
use App\Livewire\Cases\Show as CaseShow;
use App\Livewire\Admin\Users as AdminUsers;
use App\Http\Middleware\EnsureAccountSession;
use App\Models\CaseAssignmentEvent;
use App\Models\CaseAnswerRevision;
use App\Models\CaseMessage;
use App\Models\ConsultationCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CaseFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_requester_can_submit_and_read_their_case(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        Livewire::test(CreateCase::class)
            ->set('subject', 'ปรับขนาดยาตามผลตรวจ')
            ->set('question', 'ควรปรับขนาดยาอย่างไร')
            ->set('context', 'ผู้ใหญ่ น้ำหนัก 70 กิโลกรัม ผลตรวจล่าสุดพร้อมใช้งาน')
            ->set('priority', 'urgent')
            ->call('submit')
            ->assertRedirect();

        $case = ConsultationCase::query()->firstOrFail();
        $this->assertDatabaseHas('consultation_cases', [
            'id' => $case->id,
            'requester_id' => $user->id,
            'priority' => 'urgent',
            'status' => 'pending',
        ]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertOk()
            ->assertSee('ปรับขนาดยาตามผลตรวจ')
            ->assertSee('ควรปรับขนาดยาอย่างไร');
    }

    public function test_case_header_actions_use_safe_case_list_return_state(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', [
            'case' => $case->id,
            'from' => 'cases',
            'search' => 'warfarin dose',
            'status' => 'pending',
            'question_type' => 'availability',
        ]))
            ->assertOk()
            ->assertSee('>รับงาน<', false)
            ->assertSee('>ปิดเคส<', false)
            ->assertSee('>ย้อนกลับ<', false)
              ->assertSee('>ลบคำถามนี้<', false)
            ->assertSee('/cases?search=warfarin%20dose&amp;status=pending&amp;question_type=availability', false);

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);

        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertOk()
            ->assertSee('>ปิดเคส<', false)
            ->assertDontSee('>รับงาน<', false)
              ->assertDontSee('>ลบคำถามนี้<', false);

        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id, 'return' => 'https://example.com']))
            ->assertOk()
            ->assertSee('/cases"', false)
            ->assertDontSee('search=', false);
    }

    public function test_case_header_hides_actions_for_unauthorized_states(): void
    {
        $requester = User::factory()->create();
        $other = User::factory()->create();
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'status' => 'closed',
            'redacted_at' => now(),
        ]);

        $this->actingAs($other)->withSession(['account_session_version' => $other->session_version]);

        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertForbidden();
    }

    public function test_requesters_are_isolated_from_each_other(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $case = ConsultationCase::factory()->create(['requester_id' => $owner->id, 'subject' => 'ข้อมูลส่วนตัวของเจ้าของเคส']);
        $this->actingAs($other)->withSession(['account_session_version' => $other->session_version]);

        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertForbidden();
        Livewire::test(CaseIndex::class)->assertDontSee('ข้อมูลส่วนตัวของเจ้าของเคส');
    }

    public function test_dis_team_can_read_the_full_case_queue(): void
    {
        $owner = User::factory()->create(['display_name' => 'ผู้ถามหนึ่ง']);
        $other = User::factory()->create(['display_name' => 'ผู้ถามสอง']);
        $first = ConsultationCase::factory()->create(['requester_id' => $owner->id, 'subject' => 'เคสแรก']);
        ConsultationCase::factory()->create(['requester_id' => $other->id, 'subject' => 'เคสที่สอง']);
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(CaseIndex::class)
            ->assertSee('เคสแรก')
            ->assertSee('เคสที่สอง');
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $first->id]))
            ->assertOk();
    }

    public function test_admin_without_dis_cannot_read_another_users_case(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $owner->id]);
        $this->actingAs($admin)->withSession(['account_session_version' => $admin->session_version]);

        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertForbidden();
    }

    public function test_guests_cannot_open_case_pages(): void
    {
        $this->get(route('cases.index'))->assertRedirect(route('login'));
        $this->get(route('cases.create'))->assertRedirect(route('login'));
    }

    public function test_case_search_is_scoped_and_can_filter_status(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ownCase = ConsultationCase::factory()->create([
            'requester_id' => $owner->id,
            'subject' => 'Own search result',
            'question' => 'Question with shared-search-term',
            'status' => 'closed',
        ]);
        ConsultationCase::factory()->create([
            'requester_id' => $other->id,
            'subject' => 'Other private search result',
            'question' => 'Question with shared-search-term',
        ]);

        $this->actingAs($owner)->withSession(['account_session_version' => $owner->session_version]);
        Livewire::test(CaseIndex::class)
            ->set('search', 'shared-search-term')
            ->assertSee('Own search result')
            ->assertDontSee('Other private search result')
            ->set('status', 'pending')
            ->assertDontSee('Own search result');

        $this->assertDatabaseHas('consultation_cases', ['id' => $ownCase->id, 'status' => 'closed']);
    }

    public function test_dis_searches_case_messages_and_role_revocation_applies_on_next_search(): void
    {
        $owner = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $owner->id,
            'subject' => 'Queue case',
            'question' => 'General question',
        ]);
        CaseMessage::create([
            'consultation_case_id' => $case->id,
            'sender_id' => $owner->id,
            'body' => 'message-only-search-term',
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $component = Livewire::test(CaseIndex::class)
            ->set('search', 'message-only-search-term')
            ->assertSee('Queue case');

        $dis->update(['roles' => ['requester']]);
        $component->set('search', 'message-only-search-term')->assertDontSee('Queue case');
    }

    public function test_dis_can_accept_once_and_both_sides_can_send_persistent_messages(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->call('accept')
            ->assertHasNoErrors()
            ->assertDispatched('dis-toast');

        $this->assertDatabaseHas('consultation_cases', ['id' => $case->id, 'assignee_id' => $dis->id, 'status' => 'in_progress']);
        $this->assertDatabaseHas('case_assignment_events', ['consultation_case_id' => $case->id, 'actor_id' => $dis->id, 'event' => 'accepted']);

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('message', 'คำตอบจากทีม DIS')
            ->call('sendMessage')
            ->assertHasNoErrors()
            ->assertDispatched('dis-toast');

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->assertSee('คำตอบจากทีม DIS')
            ->set('message', 'ข้อมูลเพิ่มเติมจากผู้ถาม')
            ->call('sendMessage')
            ->assertHasNoErrors();

        $this->assertSame(2, CaseMessage::query()->where('consultation_case_id', $case->id)->count());
    }

    public function test_only_one_dis_can_win_a_concurrent_acceptance(): void
    {
        $first = User::factory()->create(['roles' => ['requester', 'dis']]);
        $second = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create();

        $this->actingAs($first)->withSession(['account_session_version' => $first->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])->call('accept')->assertHasNoErrors();

        $this->actingAs($second)->withSession(['account_session_version' => $second->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])->call('accept')->assertHasErrors('case');

        $this->assertDatabaseHas('consultation_cases', ['id' => $case->id, 'assignee_id' => $first->id]);
        $this->assertSame(1, CaseAssignmentEvent::query()->where('consultation_case_id', $case->id)->where('event', 'accepted')->count());
    }

    public function test_removing_dis_role_requeues_open_cases_with_history(): void
    {
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['assignee_id' => $dis->id, 'status' => 'in_progress']);
        CaseAssignmentEvent::create(['consultation_case_id' => $case->id, 'actor_id' => $dis->id, 'assignee_id' => $dis->id, 'event' => 'accepted']);

        $this->actingAs($admin)->withSession(['account_session_version' => $admin->session_version]);
        Livewire::test(AdminUsers::class)->call('toggleRole', $dis->id, 'dis')->assertHasNoErrors();

        $this->assertDatabaseHas('consultation_cases', ['id' => $case->id, 'assignee_id' => null, 'status' => 'pending']);
        $this->assertDatabaseHas('case_assignment_events', ['consultation_case_id' => $case->id, 'actor_id' => $admin->id, 'event' => 'requeued']);
    }

    public function test_suspended_dis_account_requeues_open_cases(): void
    {
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['assignee_id' => $dis->id, 'status' => 'in_progress']);

        $this->actingAs($admin)->withSession(['account_session_version' => $admin->session_version]);
        Livewire::test(AdminUsers::class)->call('toggleActive', $dis->id)->assertHasNoErrors();

        $this->assertDatabaseHas('consultation_cases', ['id' => $case->id, 'assignee_id' => null, 'status' => 'pending']);
        $this->assertDatabaseHas('case_assignment_events', ['consultation_case_id' => $case->id, 'actor_id' => $admin->id, 'event' => 'requeued']);
    }

    public function test_dis_can_save_and_approve_versioned_primary_answers(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'assignee_id' => $dis->id,
            'status' => 'in_progress',
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', "# Initial answer\n\n**Take daily**\n\n- Monitor response")
            ->call('saveAnswerDraft')
            ->assertDispatched('dis-toast', type: 'success', message: 'บันทึกฉบับร่างสำเร็จ')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('case_answer_revisions', [
            'consultation_case_id' => $case->id,
            'version' => 1,
            'body_markdown' => "# Initial answer\n\n**Take daily**\n\n- Monitor response",
        ]);

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertOk()
            ->assertDontSee('Initial answer');

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', '# Approved answer\n\nUse the updated plan.')
            ->call('approveAnswer')
            ->assertDispatched('dis-toast', type: 'success', message: 'อนุมัติและส่งคำตอบสำเร็จ')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('consultation_cases', ['id' => $case->id, 'status' => 'answered', 'answer_version' => 2]);
        $this->assertSame(2, CaseAnswerRevision::query()->where('consultation_case_id', $case->id)->count());

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertOk()
            ->assertSee('Approved answer')
            ->assertSee('แก้ไขแล้ว');
    }

    public function test_stale_answer_revision_cannot_overwrite_newer_work(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['assignee_id' => $dis->id, 'status' => 'in_progress']);
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        $stale = Livewire::test(CaseShow::class, ['case' => $case->id]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'Newer answer')
            ->call('saveAnswerDraft')
            ->assertHasNoErrors();

        $stale->set('answer', 'Stale answer')->call('saveAnswerDraft')->assertHasErrors('answer');
        $this->assertSame(1, CaseAnswerRevision::query()->where('consultation_case_id', $case->id)->count());
    }

    public function test_requester_can_close_and_reopen_a_case_with_a_follow_up_message(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'assignee_id' => $dis->id,
            'status' => 'answered',
        ]);

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->call('closeCase')
            ->assertHasNoErrors()
            ->assertDispatched('dis-toast');
        $this->assertDatabaseHas('consultation_cases', ['id' => $case->id, 'status' => 'closed']);

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('message', 'Please clarify the follow-up.')
            ->call('sendMessage')
            ->assertHasNoErrors()
            ->assertDispatched('dis-toast');

        $this->assertDatabaseHas('consultation_cases', ['id' => $case->id, 'status' => 'in_progress']);
        $this->assertDatabaseHas('case_assignment_events', ['consultation_case_id' => $case->id, 'event' => 'reopened']);
        $this->assertDatabaseHas('case_messages', ['consultation_case_id' => $case->id, 'body' => 'Please clarify the follow-up.']);
    }
}
