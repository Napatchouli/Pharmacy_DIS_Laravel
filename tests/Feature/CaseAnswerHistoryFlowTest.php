<?php

namespace Tests\Feature;

use App\Livewire\Cases\Show as CaseShow;
use App\Livewire\History\Index as HistoryIndex;
use App\Models\CaseAnswerHistory;
use App\Models\CaseAnswerRevision;
use App\Models\ConsultationCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CaseAnswerHistoryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_successful_answer_approvals_are_recorded(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis'], 'username' => 'answer-dis']);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'assignee_id' => $dis->id,
            'status' => 'in_progress',
            'subject' => 'วิธีใช้ยาสำหรับผู้ป่วยนอก',
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'ร่างคำตอบที่ยังไม่เปิดให้ผู้ถามอ่าน')
            ->call('saveAnswerDraft')
            ->assertHasNoErrors();
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'คำตอบฉบับแรกที่อนุมัติแล้ว')
            ->call('approveAnswer')
            ->assertHasNoErrors();
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'ร่างคำตอบฉบับใหม่')
            ->call('saveAnswerDraft')
            ->assertHasNoErrors();
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'คำตอบฉบับใหม่ที่อนุมัติแล้ว')
            ->call('approveAnswer')
            ->assertHasNoErrors();

        $this->assertSame(2, CaseAnswerHistory::query()->where('consultation_case_id', $case->id)->count());
        $this->assertSame(
            ['approved', 'approved'],
            CaseAnswerHistory::query()->where('consultation_case_id', $case->id)->pluck('action')->all(),
        );
        $this->assertDatabaseHas('case_answer_histories', [
            'consultation_case_id' => $case->id,
            'username' => 'answer-dis',
            'action' => 'approved',
            'subject' => 'วิธีใช้ยาสำหรับผู้ป่วยนอก',
        ]);

        Livewire::test(HistoryIndex::class)
            ->assertSee('วิธีใช้ยาสำหรับผู้ป่วยนอก')
            ->assertSee('dis-history-table__subject-title')
            ->assertSee('อนุมัติคำตอบ')
            ->assertSee('answer-dis')
            ->assertDontSee('ร่างคำตอบที่ยังไม่เปิดให้ผู้ถามอ่าน')
            ->assertDontSee('คำตอบฉบับแรกที่อนุมัติแล้ว')
            ->assertDontSee('คำตอบฉบับใหม่ที่อนุมัติแล้ว');
    }

    public function test_case_redaction_scrubs_all_case_answer_history_subjects(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis'], 'username' => 'redaction-dis']);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'assignee_id' => $dis->id,
            'status' => 'in_progress',
            'subject' => 'ข้อมูลเคสที่ต้องปกปิด',
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'คำตอบที่อนุมัติ')
            ->call('approveAnswer');
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->call('redactCase')
            ->assertHasNoErrors();

        $this->assertSame(
            ['เคสที่ปกปิดแล้ว'],
            CaseAnswerHistory::query()->where('consultation_case_id', $case->id)->pluck('subject')->all(),
        );
        Livewire::test(HistoryIndex::class)
            ->assertSee('เคสที่ปกปิดแล้ว')
            ->assertDontSee('ข้อมูลเคสที่ต้องปกปิด');
    }

    public function test_case_answer_history_is_server_denied_to_non_dis_and_revoked_users(): void
    {
        $member = User::factory()->create(['roles' => ['requester']]);
        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware()->get(route('history.index'))->assertForbidden();

        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(HistoryIndex::class)->assertSee('ประวัติตอบคำถามเคส');
        $dis->update(['roles' => ['requester']]);
        $this->withoutMiddleware()->get(route('history.index'))->assertForbidden();

        $suspended = User::factory()->create(['roles' => ['requester', 'dis'], 'is_active' => false]);
        $this->actingAs($suspended)->withSession(['account_session_version' => $suspended->session_version]);
        $this->withoutMiddleware()->get(route('history.index'))->assertForbidden();
    }
}
