<?php

namespace Tests\Feature;

use App\Livewire\Cases\Create as CreateCase;
use App\Models\ConsultationCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UrgencyToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_case_create_uses_normal_as_the_default_and_exposes_an_accessible_toggle_group(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        Livewire::test(CreateCase::class)
            ->assertSet('priority', 'normal')
            ->assertSee('role="radiogroup"', false)
            ->assertSee('aria-label="ระดับความเร่งด่วน"', false)
            ->assertSee('value="normal"', false)
            ->assertSee('value="urgent"', false)
            ->assertSee('dis-priority-toggle--normal is-selected', false)
            ->assertSee('ปกติ')
            ->assertSee('เร่งด่วน')
            ->assertSee('ไม่รับประกันเวลาตอบ');
    }

    public function test_both_priority_values_persist_after_case_creation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        foreach (['normal', 'urgent'] as $priority) {
            Livewire::test(CreateCase::class)
                ->set('subject', "Priority $priority case")
                ->set('question', 'Synthetic question for priority persistence')
                ->set('priority', $priority)
                ->call('submit')
                ->assertRedirect()
                ->assertSessionHas('dis_toast', [
                    'type' => 'success',
                    'message' => 'ส่งเคสสำเร็จ กำลังเปิดรายละเอียดเคส',
                ]);
        }

        $this->assertSame(
            ['normal', 'urgent'],
            ConsultationCase::query()->orderBy('id')->pluck('priority')->all(),
        );
    }

    public function test_untrusted_priority_is_rejected_without_persisting_a_case(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);

        Livewire::test(CreateCase::class)
            ->set('subject', 'Invalid priority case')
            ->set('question', 'Synthetic invalid priority question')
            ->set('priority', 'critical')
            ->call('submit')
            ->assertHasErrors(['priority' => 'in'])
            ->assertSet('priority', 'critical')
            ->assertDispatched('dis-toast')
            ->assertDispatched('dis-focus-validation');

        $this->assertDatabaseCount('consultation_cases', 0);
    }
}
