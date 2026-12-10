<?php

namespace Tests\Feature;

use App\Livewire\Cases\Index as CaseIndex;
use App\Models\CaseAnswerRevision;
use App\Models\ConsultationCase;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CaseAttributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_case_list_uses_latest_visible_approved_author_and_approval_time_without_answer_bodies(): void
    {
        $requester = User::factory()->create(['display_name' => 'ผู้ถามในรายการ']);
        $firstAuthor = User::factory()->create(['display_name' => 'ผู้ตอบฉบับแรก']);
        $latestAuthor = User::factory()->create(['display_name' => 'ผู้ตอบฉบับล่าสุด']);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'subject' => 'เคสแสดงข้อมูลผู้ตอบล่าสุด',
            'created_at' => CarbonImmutable::parse('2026-01-02 08:15:00'),
            'updated_at' => CarbonImmutable::parse('2026-01-04 10:20:00'),
            'answer_version' => 3,
            'status' => 'in_progress',
        ]);
        CaseAnswerRevision::create([
            'consultation_case_id' => $case->id,
            'author_id' => $firstAuthor->id,
            'version' => 1,
            'body_markdown' => 'PRIVATE FIRST ANSWER BODY',
            'approved_at' => CarbonImmutable::parse('2026-01-03 09:10:00'),
        ]);
        CaseAnswerRevision::create([
            'consultation_case_id' => $case->id,
            'author_id' => $latestAuthor->id,
            'version' => 2,
            'body_markdown' => 'PRIVATE LATEST ANSWER BODY',
            'approved_at' => CarbonImmutable::parse('2026-01-04 10:20:00'),
        ]);
        CaseAnswerRevision::create([
            'consultation_case_id' => $case->id,
            'author_id' => $firstAuthor->id,
            'version' => 3,
            'body_markdown' => 'PRIVATE DRAFT BODY',
            'approved_at' => null,
        ]);

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);

        Livewire::test(CaseIndex::class)
            ->assertSee('เคสแสดงข้อมูลผู้ตอบล่าสุด')
            ->assertSee('ผู้ถามในรายการ')
            ->assertSee('ส่งเมื่อ 02/01/2026 15:15')
            ->assertSee('ผู้ตอบ: ผู้ตอบฉบับล่าสุด')
            ->assertSee('ตอบเมื่อ 04/01/2026 17:20')
            ->assertDontSee('ผู้ตอบฉบับแรก')
            ->assertDontSee('PRIVATE FIRST ANSWER BODY')
            ->assertDontSee('PRIVATE LATEST ANSWER BODY')
            ->assertDontSee('PRIVATE DRAFT BODY')
            ->assertDontSee('ยังไม่มีคำตอบ');

        $component = app(CaseIndex::class);
        $view = $component->render();
        $listedCase = $view->getData()['cases']->firstWhere('subject', 'เคสแสดงข้อมูลผู้ตอบล่าสุด');
        $this->assertTrue($listedCase->relationLoaded('visibleApprovedAnswerRevisions'));
        $this->assertTrue($listedCase->visibleApprovedAnswerRevisions->first()->relationLoaded('author'));
    }

    public function test_case_list_hides_redacted_answer_attribution_and_keeps_requester_isolation(): void
    {
        $owner = User::factory()->create(['display_name' => 'เจ้าของที่เห็นได้']);
        $other = User::factory()->create();
        $oldAuthor = User::factory()->create(['display_name' => 'ผู้ตอบที่ยังเห็นได้']);
        $redactedAuthor = User::factory()->create(['display_name' => 'ผู้ตอบที่ถูกปกปิด']);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $owner->id,
            'subject' => 'เคสมี revision ที่ถูกปกปิด',
            'status' => 'answered',
        ]);
        CaseAnswerRevision::create([
            'consultation_case_id' => $case->id,
            'author_id' => $oldAuthor->id,
            'version' => 1,
            'body_markdown' => 'visible approved answer',
            'approved_at' => now()->subDay(),
        ]);
        CaseAnswerRevision::create([
            'consultation_case_id' => $case->id,
            'author_id' => $redactedAuthor->id,
            'version' => 2,
            'body_markdown' => 'redacted approved answer',
            'approved_at' => now(),
            'redacted_at' => now(),
        ]);
        $noAnswer = ConsultationCase::factory()->create([
            'requester_id' => $owner->id,
            'subject' => 'เคสยังไม่มีคำตอบ',
        ]);

        $this->actingAs($owner)->withSession(['account_session_version' => $owner->session_version]);
        Livewire::test(CaseIndex::class)
            ->assertSee('เคสมี revision ที่ถูกปกปิด')
            ->assertSee('ผู้ตอบ: ผู้ตอบที่ยังเห็นได้')
            ->assertDontSee('ผู้ตอบที่ถูกปกปิด')
            ->assertSee('เคสยังไม่มีคำตอบ')
            ->assertSee('ยังไม่มีคำตอบ');

        $this->actingAs($other)->withSession(['account_session_version' => $other->session_version]);
        Livewire::test(CaseIndex::class)
            ->assertDontSee('เคสมี revision ที่ถูกปกปิด')
            ->assertDontSee('เคสยังไม่มีคำตอบ')
            ->assertDontSee('ผู้ตอบที่ถูกปกปิด');

        $this->assertDatabaseHas('consultation_cases', ['id' => $noAnswer->id, 'requester_id' => $owner->id]);
    }
}
