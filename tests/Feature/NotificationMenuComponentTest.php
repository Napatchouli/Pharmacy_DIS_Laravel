<?php

namespace Tests\Feature;

use App\Livewire\Notifications\Menu;
use App\Models\CaseNotification;
use App\Models\ConsultationCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationMenuComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_starts_closed_and_renders_accessible_latest_items_when_opened(): void
    {
        $user = User::factory()->create();
        $case = ConsultationCase::factory()->create([
            'requester_id' => $user->id,
            'subject' => 'หัวเรื่องเคสในเมนูแจ้งเตือน',
        ]);
        CaseNotification::create([
            'recipient_id' => $user->id,
            'consultation_case_id' => $case->id,
            'event' => 'answer',
        ]);
        $this->actingAsWithSession($user);

        Livewire::test(Menu::class)
            ->assertSet('isOpen', false)
            ->assertDontSee('role="menu"', false)
            ->call('toggle')
            ->assertSet('isOpen', true)
            ->assertSee('role="menu"', false)
            ->assertSee('role="menuitem"', false)
            ->assertSee('ดูทั้งหมด')
            ->assertSee($case->subject)
            ->assertSee('มีคำตอบกลับในเคสของคุณ')
            ->assertSee('ยังไม่ได้อ่าน');
    }

    public function test_reopening_menu_refreshes_read_state_without_polling_or_stale_snapshot(): void
    {
        $user = User::factory()->create();
        $case = ConsultationCase::factory()->create(['requester_id' => $user->id]);
        $notification = CaseNotification::create([
            'recipient_id' => $user->id,
            'consultation_case_id' => $case->id,
            'event' => 'answer',
        ]);
        $this->actingAsWithSession($user);

        $component = Livewire::test(Menu::class)
            ->call('toggle')
            ->assertSee('class="dis-notification-menu__item is-unread"', false);

        $notification->update(['read_at' => now()]);

        $component
            ->call('close')
            ->call('toggle')
            ->assertDontSee('class="dis-notification-menu__item is-unread"', false)
            ->assertSee('อ่านแล้ว');
    }

    public function test_clicking_item_marks_it_read_and_redirects_to_server_resolved_case(): void
    {
        $user = User::factory()->create();
        $case = ConsultationCase::factory()->create(['requester_id' => $user->id]);
        $notification = CaseNotification::create([
            'recipient_id' => $user->id,
            'consultation_case_id' => $case->id,
            'event' => 'answer',
        ]);
        $this->actingAsWithSession($user);

        Livewire::test(Menu::class)
            ->call('openNotification', $notification->id)
            ->assertRedirect(route('cases.show', ['case' => $case->id]));

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertSame('success', session('dis_toast.type'));
    }

    private function actingAsWithSession(User $user): void
    {
        $this->actingAs($user)->withSession([
            'account_session_version' => $user->session_version,
        ]);
    }
}
