<?php

namespace Tests\Feature;

use App\Livewire\Cases\Index as CaseIndex;
use App\Models\ConsultationCase;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CaseKanbanFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_dis_defaults_to_four_column_kanban_with_safe_card_metadata_and_ordering(): void
    {
        $requester = User::factory()->create();
        $assignee = User::factory()->create(['display_name' => 'เภสัชกรผู้รับผิดชอบ']);
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);

        ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'assignee_id' => $assignee->id,
            'status' => 'pending',
            'priority' => 'urgent',
            'subject' => 'เคสเร่งด่วนเก่าสุด',
            'question' => 'ข้อมูลคำถามส่วนตัวต้องไม่อยู่บนการ์ด',
            'created_at' => CarbonImmutable::parse('2026-01-01 08:00:00'),
            'updated_at' => CarbonImmutable::parse('2026-01-01 08:00:00'),
        ]);
        ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'status' => 'pending',
            'priority' => 'normal',
            'subject' => 'เคสปกติใหม่กว่า',
            'created_at' => CarbonImmutable::parse('2026-01-02 08:00:00'),
            'updated_at' => CarbonImmutable::parse('2026-01-02 08:00:00'),
        ]);
        ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'status' => 'in_progress',
            'subject' => 'เคสกำลังดำเนินการ',
            'created_at' => CarbonImmutable::parse('2026-01-03 08:00:00'),
            'updated_at' => CarbonImmutable::parse('2026-01-05 08:00:00'),
        ]);
        ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'status' => 'answered',
            'subject' => 'เคสตอบแล้ว',
            'updated_at' => CarbonImmutable::parse('2026-01-06 08:00:00'),
        ]);
        ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'status' => 'closed',
            'subject' => 'เคสปิดแล้ว',
            'updated_at' => CarbonImmutable::parse('2026-01-07 08:00:00'),
        ]);
        ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'status' => 'deleted',
            'subject' => 'เคสที่ลบแล้วต้องไม่แสดง',
        ]);
        ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'status' => 'pending',
            'redacted_at' => now(),
            'subject' => 'เคสที่ปกปิดแล้วต้องไม่แสดง',
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(CaseIndex::class)
            ->assertSee('dis-case-kanban')
            ->assertSee('รอรับงาน')
            ->assertSee('กำลังดำเนินการ')
            ->assertSee('ตอบแล้ว')
            ->assertSee('ปิดเคส')
            ->assertSeeInOrder(['เคสเร่งด่วนเก่าสุด', 'เคสปกติใหม่กว่า'])
            ->assertSee('เภสัชกรผู้รับผิดชอบ')
            ->assertSee('อัปเดตล่าสุด')
            ->assertDontSee('ข้อมูลคำถามส่วนตัวต้องไม่อยู่บนการ์ด')
            ->assertDontSee('เคสที่ลบแล้วต้องไม่แสดง')
            ->assertDontSee('เคสที่ปกปิดแล้วต้องไม่แสดง');
    }

    public function test_kanban_loads_more_cases_per_column_and_keeps_the_other_columns_independent(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);

        for ($index = 1; $index <= 9; $index++) {
            ConsultationCase::factory()->create([
                'requester_id' => $requester->id,
                'status' => 'pending',
                'subject' => "pending-card-{$index}",
                'created_at' => CarbonImmutable::parse("2026-01-{$index} 08:00:00"),
                'updated_at' => CarbonImmutable::parse("2026-01-{$index} 08:00:00"),
            ]);
        }

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(CaseIndex::class)
            ->assertSee('pending-card-1')
            ->assertDontSee('pending-card-9')
            ->call('loadMore', 'pending')
            ->assertSee('pending-card-9');
    }

    public function test_view_toggle_and_case_return_preserve_kanban_or_table_mode_and_filters(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id, 'subject' => 'เคสคงโหมดรายการ']);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('cases.index', [
                'view' => 'table',
                'search' => 'เคสคงโหมดรายการ',
                'status' => 'pending',
                'question_type' => 'all',
            ]))
            ->assertOk()
            ->assertSee('dis-case-list', false)
            ->assertSee('view=kanban', false)
            ->assertSee('search=', false);

        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('cases.show', [
                'case' => $case->id,
                'from' => 'cases',
                'view' => 'kanban',
                'search' => 'เคสคงโหมดรายการ',
                'status' => 'pending',
                'question_type' => 'all',
            ]))
            ->assertOk()
            ->assertSee('view=kanban', false)
            ->assertSee('search=', false)
            ->assertSee('status=pending', false);
    }

    public function test_non_dis_users_are_forced_to_the_existing_table_and_revoked_dis_cannot_load_more(): void
    {
        $member = User::factory()->create();
        ConsultationCase::factory()->create(['requester_id' => $member->id, 'subject' => 'สมาชิกเห็นตารางเดิม']);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('cases.index', ['view' => 'kanban']))
            ->assertOk()
            ->assertSee('dis-case-list', false)
            ->assertDontSee('dis-case-kanban', false);

        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        ConsultationCase::factory()->create(['requester_id' => $member->id]);
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $component = app(CaseIndex::class);
        $component->mount();
        $dis->update(['roles' => ['requester']]);

        try {
            $component->loadMore('pending');
            $this->fail('A revoked DIS account must not load Kanban data');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }
}
