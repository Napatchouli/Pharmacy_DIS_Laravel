<?php

namespace Tests\Feature;

use App\Livewire\Cases\Index as CaseIndex;
use App\Models\ConsultationCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CaseBadgeStyleTest extends TestCase
{
    use RefreshDatabase;

    public function test_case_list_exposes_semantic_classes_for_each_status_and_priority(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $requester = User::factory()->create();

        foreach (['pending', 'in_progress', 'answered', 'closed'] as $status) {
            ConsultationCase::factory()->create([
                'requester_id' => $requester->id,
                'status' => $status,
                'subject' => "T37 {$status}",
                'priority' => 'normal',
            ]);
        }

        ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'status' => 'pending',
            'subject' => 'T37 urgent',
            'priority' => 'urgent',
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(CaseIndex::class)
            ->assertSee('class="dis-status is-pending"', false)
            ->assertSee('class="dis-status is-in-progress"', false)
            ->assertSee('class="dis-status is-answered"', false)
            ->assertSee('class="dis-status is-closed"', false)
            ->assertSee('class="dis-priority is-normal"', false)
            ->assertSee('class="dis-priority is-urgent"', false)
            ->assertSee('รอรับงาน')
            ->assertSee('กำลังดำเนินการ')
            ->assertSee('ตอบแล้ว')
            ->assertSee('ปิดเคส')
            ->assertSee('ปกติ')
            ->assertSee('เร่งด่วน');
    }
}
