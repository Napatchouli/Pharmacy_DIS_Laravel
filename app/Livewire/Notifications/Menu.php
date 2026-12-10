<?php

namespace App\Livewire\Notifications;

use App\Models\User;
use App\Services\NotificationMenuService;
use Livewire\Component;

class Menu extends Component
{
    public bool $isOpen = false;

    public function toggle(): void
    {
        $this->authorizedUser();
        $this->isOpen = ! $this->isOpen;
    }

    public function close(): void
    {
        $this->authorizedUser();
        $this->isOpen = false;
    }

    public function openNotification(int $notificationId): void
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
        $menu = app(NotificationMenuService::class)->snapshot($user);

        return view('livewire.notifications.menu', [
            'menu' => $menu,
        ]);
    }
}
