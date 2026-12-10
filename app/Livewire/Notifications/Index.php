<?php

namespace App\Livewire\Notifications;

use App\Models\CaseNotification;
use App\Models\User;
use App\Services\NotificationMenuService;
use Livewire\Component;

class Index extends Component
{
    public function open(int $notificationId): void
    {
        $user = $this->authorizedUser();
        $targetUrl = app(NotificationMenuService::class)->open($user, $notificationId);
        session()->flash('dis_toast', [
            'type' => 'success',
            'message' => 'เปิดการแจ้งเตือนแล้ว กำลังเปิดเคส',
        ]);
        $this->redirect($targetUrl);
    }

    private function authorizedUser(): User
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active, 403);

        return $user;
    }

    public function render()
    {
        $user = $this->authorizedUser();
        $notifications = CaseNotification::query()
            ->visibleTo($user)
            ->with(['consultationCase:id,subject,redacted_at'])
            ->latest('created_at')
            ->latest('id')
            ->limit(50)
            ->get();
        $unreadCount = CaseNotification::query()
            ->visibleTo($user)
            ->whereNull('read_at')
            ->count();

        return view('livewire.notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ])->layout('components.layouts.auth');
    }
}
