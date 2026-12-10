<?php

namespace App\Services;

use App\Models\CaseNotification;
use App\Models\ConsultationCase;
use App\Support\DateTimeDisplay;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NotificationMenuService
{
    public const ITEM_LIMIT = 10;

    /**
     * Return the sanitized read model consumed by the Navbar notification menu.
     *
     * The payload contains the current authorized case subject plus event
     * metadata. It never serializes the question, context, messages, or answer
     * body, and the subject is resolved only after the visibility query.
     * Every call re-reads the active user and, when present, the current session version.
     *
     * @return array{notifications: array<int, array<string, mixed>>, unread_count: int, has_more: bool, empty_state: array{title: string, description: string}}
     */
    public function snapshot(User $user): array
    {
        $user = $this->currentUser($user);
        $visible = $this->visibleQuery($user);
        $total = (clone $visible)->count();
        $unreadCount = (clone $visible)->whereNull('read_at')->count();
        $notifications = (clone $visible)
            ->with(['consultationCase:id,subject,redacted_at'])
            ->latest('created_at')
            ->latest('id')
            ->limit(self::ITEM_LIMIT)
            ->get();

        return [
            'notifications' => $this->serializeNotifications($notifications),
            'unread_count' => $unreadCount,
            'has_more' => $total > self::ITEM_LIMIT,
            'empty_state' => [
                'title' => 'ยังไม่มีแจ้งเตือน',
                'description' => 'เมื่อมีเหตุการณ์ของเคสที่เกี่ยวข้อง ระบบจะแสดงรายการนี้ภายในเว็บ',
            ],
        ];
    }

    /**
     * Mark one authorized notification as read and return a server-generated
     * destination. The notification ID is the only client input; the case
     * target is resolved again under the current user's authorization.
     */
    public function open(User $user, int $notificationId): string
    {
        $user = $this->currentUser($user);

        return DB::transaction(function () use ($user, $notificationId): string {
            $notification = $this->visibleQuery($user)
                ->lockForUpdate()
                ->findOrFail($notificationId);

            $case = $this->authorizedCase($user, (int) $notification->consultation_case_id);
            $notification->update(['read_at' => now()]);

            return route('cases.show', ['case' => $case->id]);
        });
    }

    /**
     * @param Collection<int, CaseNotification> $notifications
     * @return array<int, array<string, mixed>>
     */
    private function serializeNotifications(Collection $notifications): array
    {
        return $notifications->map(function (CaseNotification $notification): array {
            $createdAt = $notification->created_at;

            return [
                'id' => (int) $notification->id,
                'event' => $notification->event,
                'label' => $this->subjectLabel($notification),
                'event_label' => $this->eventLabel($notification->event),
                'created_at' => $createdAt?->toIso8601String(),
                'display_time' => DateTimeDisplay::format($createdAt),
                'is_read' => ! $notification->isUnread(),
                'status_label' => $notification->isUnread() ? 'ยังไม่ได้อ่าน' : 'อ่านแล้ว',
                'target_url' => route('cases.show', ['case' => $notification->consultation_case_id]),
            ];
        })->values()->all();
    }

    public function subjectLabel(CaseNotification $notification): string
    {
        $subject = trim((string) $notification->consultationCase?->subject);

        return $subject !== '' ? $subject : 'หัวเรื่องเคสไม่พร้อมใช้งาน';
    }

    public function eventLabel(string $event): string
    {
        return match ($event) {
            'new_question' => 'มีคำถามใหม่ในคิวทีม DIS',
            'assignment' => 'มีการมอบหมายเคสให้คุณ',
            'answer' => 'มีคำตอบกลับในเคสของคุณ',
            default => 'มีเหตุการณ์ใหม่ในเคส',
        };
    }

    private function visibleQuery(User $user): Builder
    {
        return CaseNotification::query()->visibleTo($user);
    }

    private function authorizedCase(User $user, int $caseId): ConsultationCase
    {
        return ConsultationCase::query()
            ->whereKey($caseId)
            ->whereNull('redacted_at')
            ->when(! $user->hasRole('dis'), fn (Builder $query) => $query->where('requester_id', $user->id))
            ->firstOrFail();
    }

    private function currentUser(User $user): User
    {
        $authenticatedId = auth()->id();
        abort_unless($authenticatedId !== null && (int) $authenticatedId === (int) $user->id, 403);

        $currentUser = User::query()->find($authenticatedId);
        $sessionVersion = session('account_session_version');

        abort_unless($currentUser?->is_active, 403);

        // HTTP requests are already guarded by EnsureAccountSession. When a
        // session version is present, re-check it here as well so a menu action
        // cannot continue with an invalidated session between requests.
        if ($sessionVersion !== null) {
            abort_unless((int) $sessionVersion === (int) $currentUser->session_version, 401);
        }

        return $currentUser;
    }
}
