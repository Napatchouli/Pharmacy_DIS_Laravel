<?php

namespace Tests\Feature;

use App\Livewire\Cases\Show as CaseShow;
use App\Models\CaseAnswerReference;
use App\Models\CaseAnswerRevision;
use App\Models\ConsultationCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CaseReadingUxTest extends TestCase
{
    use RefreshDatabase;

    public function test_urgent_case_uses_grouped_headings_popover_and_no_assignment_history(): void
    {
        $requester = User::factory()->create(['display_name' => 'ผู้ถามทดสอบ']);
        $dis = User::factory()->create(['roles' => ['requester', 'dis'], 'display_name' => 'เภสัชกรทดสอบ']);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'assignee_id' => $dis->id,
            'priority' => 'urgent',
            'status' => 'answered',
        ]);
        $revision = CaseAnswerRevision::create([
            'consultation_case_id' => $case->id,
            'author_id' => $dis->id,
            'version' => 1,
            'body_markdown' => 'Approved answer',
            'approved_at' => now(),
        ]);
        CaseAnswerReference::create([
            'case_answer_revision_id' => $revision->id,
            'citation' => 'Synthetic reference',
            'url' => 'https://example.org/reference',
            'position' => 0,
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->assertSee('คำถาม')
            ->assertSee('คำตอบหลัก')
            ->assertSee('แหล่งอ้างอิง')
            ->assertSee('ระดับความเร่งด่วน: เร่งด่วน')
            ->assertSee('ข้อมูลเคส')
            ->assertSee('ผู้ถามทดสอบ')
            ->assertSee('เภสัชกรทดสอบ')
            ->assertSee('Synthetic reference')
            ->assertSee('dis-urgency-heading is-urgent', false)
            ->assertSee('data-dis-case-popover', false)
            ->assertDontSee('dis-case-aside', false)
            ->assertDontSee('ประวัติการรับงาน');
    }

    public function test_normal_requester_case_has_empty_answer_and_reference_states_without_dis_tools(): void
    {
        $requester = User::factory()->create(['display_name' => 'ผู้ถามทั่วไป']);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'priority' => 'normal',
            'status' => 'pending',
        ]);

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->assertSee('ระดับความเร่งด่วน: ปกติ')
            ->assertSee('ยังไม่มีคำตอบหลักจากทีม DIS')
            ->assertSee('ยังไม่มีรายการอ้างอิงสำหรับคำตอบนี้')
            ->assertSee('dis-urgency-heading is-normal', false)
            ->assertDontSee('บันทึกประเภทคำถาม')
            ->assertDontSee('เพิ่มแท็ก')
            ->assertDontSee('ฉบับร่าง');
    }
}
