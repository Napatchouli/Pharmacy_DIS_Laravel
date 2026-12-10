<?php

namespace Tests\Feature;

use App\Models\CaseNotification;
use App\Models\ConsultationCase;
use App\Models\User;
use App\Services\NotificationMenuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class NotificationMenuFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_snapshot_returns_empty_state_then_sanitized_latest_ten_items_and_unread_count(): void
    {
        $user = User::factory()->create();
        $case = ConsultationCase::factory()->create([
            'requester_id' => $user->id,
            'subject' => 'หัวเรื่องเคสปัจจุบัน',
            'question' => 'เนื้อหาคำถามส่วนตัวที่ไม่ควรอยู่ในแจ้งเตือน',
        ]);
        $this->actingAsWithSession($user);

        $empty = app(NotificationMenuService::class)->snapshot($user);
        $this->assertSame([], $empty['notifications']);
        $this->assertSame(0, $empty['unread_count']);
        $this->assertFalse($empty['has_more']);
        $this->assertSame('ยังไม่มีแจ้งเตือน', $empty['empty_state']['title']);

        $created = collect(range(1, 12))->map(function (int $index) use ($user, $case): CaseNotification {
            return CaseNotification::create([
                'recipient_id' => $user->id,
                'consultation_case_id' => $case->id,
                'event' => $index % 2 === 0 ? 'answer' : 'new_question',
                'created_at' => Carbon::now()->addMinutes($index),
                'updated_at' => Carbon::now()->addMinutes($index),
            ]);
        });

        $snapshot = app(NotificationMenuService::class)->snapshot($user);

        $this->assertCount(NotificationMenuService::ITEM_LIMIT, $snapshot['notifications']);
        $this->assertSame(12, $snapshot['unread_count']);
        $this->assertTrue($snapshot['has_more']);
        $this->assertSame($created->last()->id, $snapshot['notifications'][0]['id']);
        $this->assertSame($created[2]->id, $snapshot['notifications'][9]['id']);
        $this->assertSame([
            'id',
            'event',
            'label',
            'event_label',
            'created_at',
            'display_time',
            'is_read',
            'status_label',
            'target_url',
        ], array_keys($snapshot['notifications'][0]));
        $this->assertFalse($snapshot['notifications'][0]['is_read']);
        $this->assertSame($case->subject, $snapshot['notifications'][0]['label']);
        $this->assertSame('มีคำตอบกลับในเคสของคุณ', $snapshot['notifications'][0]['event_label']);
        $this->assertStringContainsString($case->subject, json_encode($snapshot, JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString($case->question, json_encode($snapshot, JSON_UNESCAPED_UNICODE));
    }

    public function test_snapshot_reads_the_current_subject_after_authorization(): void
    {
        $user = User::factory()->create();
        $case = ConsultationCase::factory()->create([
            'requester_id' => $user->id,
            'subject' => 'หัวเรื่องก่อนแก้ไข',
        ]);
        CaseNotification::create([
            'recipient_id' => $user->id,
            'consultation_case_id' => $case->id,
            'event' => 'answer',
        ]);
        $this->actingAsWithSession($user);

        $case->update(['subject' => 'หัวเรื่องหลังแก้ไข']);

        $snapshot = app(NotificationMenuService::class)->snapshot($user);

        $this->assertSame('หัวเรื่องหลังแก้ไข', $snapshot['notifications'][0]['label']);
        $this->assertStringNotContainsString('หัวเรื่องก่อนแก้ไข', json_encode($snapshot, JSON_UNESCAPED_UNICODE));
    }

    public function test_snapshot_does_not_mark_read_and_reports_read_state_after_persistence(): void
    {
        $user = User::factory()->create();
        $case = ConsultationCase::factory()->create(['requester_id' => $user->id]);
        $notification = CaseNotification::create([
            'recipient_id' => $user->id,
            'consultation_case_id' => $case->id,
            'event' => 'answer',
        ]);
        $this->actingAsWithSession($user);

        $snapshot = app(NotificationMenuService::class)->snapshot($user);
        $this->assertNull($notification->fresh()->read_at);
        $this->assertFalse($snapshot['notifications'][0]['is_read']);
        $this->assertSame('ยังไม่ได้อ่าน', $snapshot['notifications'][0]['status_label']);

        $notification->update(['read_at' => now()]);
        $readSnapshot = app(NotificationMenuService::class)->snapshot($user);
        $this->assertSame(0, $readSnapshot['unread_count']);
        $this->assertTrue($readSnapshot['notifications'][0]['is_read']);
        $this->assertSame('อ่านแล้ว', $readSnapshot['notifications'][0]['status_label']);
    }

    public function test_snapshot_formats_notification_time_in_bangkok_timezone(): void
    {
        $user = User::factory()->create();
        $case = ConsultationCase::factory()->create(['requester_id' => $user->id]);
        $notification = CaseNotification::create([
            'recipient_id' => $user->id,
            'consultation_case_id' => $case->id,
            'event' => 'answer',
        ]);
        $notification->timestamps = false;
        $notification->forceFill([
            'created_at' => Carbon::parse('2026-12-05 18:30:00', 'UTC'),
            'updated_at' => Carbon::parse('2026-12-05 18:30:00', 'UTC'),
        ])->saveQuietly();
        $this->actingAsWithSession($user);

        $snapshot = app(NotificationMenuService::class)->snapshot($user);

        $this->assertSame('06/12/2026 01:30', $snapshot['notifications'][0]['display_time']);
    }

    public function test_open_marks_only_an_authorized_notification_and_resolves_a_server_target(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownCase = ConsultationCase::factory()->create(['requester_id' => $user->id]);
        $otherCase = ConsultationCase::factory()->create(['requester_id' => $otherUser->id]);
        $ownNotification = CaseNotification::create([
            'recipient_id' => $user->id,
            'consultation_case_id' => $ownCase->id,
            'event' => 'answer',
        ]);
        $foreignNotification = CaseNotification::create([
            'recipient_id' => $user->id,
            'consultation_case_id' => $otherCase->id,
            'event' => 'answer',
        ]);
        $this->actingAsWithSession($user);

        $target = app(NotificationMenuService::class)->open($user, $ownNotification->id);

        $this->assertSame(route('cases.show', ['case' => $ownCase->id]), $target);
        $this->assertNotNull($ownNotification->fresh()->read_at);

        try {
            app(NotificationMenuService::class)->open($user, $foreignNotification->id);
            $this->fail('An unauthorized notification should not resolve a target.');
        } catch (ModelNotFoundException) {
            $this->assertNull($foreignNotification->fresh()->read_at);
        }
    }

    public function test_role_revocation_and_redaction_hide_old_items_and_block_open(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id]);
        $notification = CaseNotification::create([
            'recipient_id' => $dis->id,
            'consultation_case_id' => $case->id,
            'event' => 'new_question',
        ]);
        $this->actingAsWithSession($dis);

        $this->assertCount(1, app(NotificationMenuService::class)->snapshot($dis)['notifications']);
        $dis->update(['roles' => ['requester']]);
        $this->assertSame([], app(NotificationMenuService::class)->snapshot($dis)['notifications']);
        $this->assertNull($notification->fresh()->read_at);

        try {
            app(NotificationMenuService::class)->open($dis, $notification->id);
            $this->fail('A revoked DIS notification should not open.');
        } catch (ModelNotFoundException) {
            $this->assertNull($notification->fresh()->read_at);
        }

        $requesterNotification = CaseNotification::create([
            'recipient_id' => $requester->id,
            'consultation_case_id' => $case->id,
            'event' => 'answer',
        ]);
        $this->actingAsWithSession($requester);
        $case->update(['redacted_at' => now()]);
        $redactedSnapshot = app(NotificationMenuService::class)->snapshot($requester);
        $this->assertSame([], $redactedSnapshot['notifications']);
        $this->assertStringNotContainsString($case->subject, json_encode($redactedSnapshot, JSON_UNESCAPED_UNICODE));

        try {
            app(NotificationMenuService::class)->open($requester, $requesterNotification->id);
            $this->fail('A redacted notification should not open.');
        } catch (ModelNotFoundException) {
            $this->assertNull($requesterNotification->fresh()->read_at);
        }
    }

    public function test_stale_session_is_rejected_before_loading_the_notification_page(): void
    {
        $user = User::factory()->create();
        $oldVersion = $user->session_version;
        $user->update(['session_version' => $user->session_version + 1]);

        $this->withSession(['account_session_version' => $oldVersion])
            ->actingAs($user)
            ->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_menu_service_cannot_load_data_for_a_different_authenticated_user(): void
    {
        $authenticated = User::factory()->create();
        $foreign = User::factory()->create();
        $this->actingAsWithSession($authenticated);

        try {
            app(NotificationMenuService::class)->snapshot($foreign);
            $this->fail('A menu snapshot must be bound to the authenticated user.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    private function actingAsWithSession(User $user): void
    {
        $this->actingAs($user)->withSession([
            'account_session_version' => $user->session_version,
        ]);
    }
}
