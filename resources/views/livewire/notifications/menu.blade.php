<div
    class="dis-nav-notifications"
    data-dis-notification-menu
    data-dis-notification-menu-open="{{ $isOpen ? 'true' : 'false' }}"
    wire:key="notification-menu"
>
    <button
        id="notification-menu-trigger"
        class="dis-nav-notifications__trigger {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}"
        type="button"
        data-dis-notification-menu-trigger
        aria-haspopup="menu"
        aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
        aria-controls="notification-menu-panel"
        aria-label="แจ้งเตือน{{ $menu['unread_count'] > 0 ? ', ยังไม่ได้อ่าน '.$menu['unread_count'].' รายการ' : '' }}"
        wire:click="toggle"
    >
        <x-heroicon-o-bell class="dis-nav-icon" aria-hidden="true" />
        <span>แจ้งเตือน</span>
        @if ($menu['unread_count'] > 0)
            <span class="dis-nav-badge" aria-hidden="true">{{ $menu['unread_count'] > 99 ? '99+' : $menu['unread_count'] }}</span>
        @endif
    </button>

    @if ($isOpen)
        <div
            id="notification-menu-panel"
            class="dis-notification-menu"
            data-dis-notification-menu-panel
            role="menu"
            aria-label="รายการแจ้งเตือน"
        >
            <div class="dis-notification-menu__header">
                <div>
                    <strong>แจ้งเตือน</strong>
                    <span class="dis-notification-menu__count">ยังไม่อ่าน {{ $menu['unread_count'] }} รายการ</span>
                </div>
                <a
                    class="dis-notification-menu__all"
                    href="{{ route('notifications.index') }}"
                    data-dis-notification-menu-item
                    role="menuitem"
                >ดูทั้งหมด</a>
            </div>

            @if (count($menu['notifications']) === 0)
                <div class="dis-notification-menu__empty" data-dis-notification-menu-item tabindex="-1">
                    <strong>{{ $menu['empty_state']['title'] }}</strong>
                    <span>{{ $menu['empty_state']['description'] }}</span>
                </div>
            @else
                <div class="dis-notification-menu__list" aria-label="รายการล่าสุด">
                    @foreach ($menu['notifications'] as $notification)
                        <button
                            class="dis-notification-menu__item {{ $notification['is_read'] ? '' : 'is-unread' }}"
                            type="button"
                            data-dis-notification-menu-item
                            data-notification-id="{{ $notification['id'] }}"
                            role="menuitem"
                            aria-label="{{ $notification['label'] }}, {{ $notification['event_label'] }}, {{ $notification['display_time'] }}, {{ $notification['status_label'] }}"
                            wire:key="notification-menu-item-{{ $notification['id'] }}"
                            wire:click="openNotification({{ $notification['id'] }})"
                        >
                            <span class="dis-notification-menu__marker" aria-hidden="true"></span>
                            <span class="dis-notification-menu__copy">
                                <strong class="dis-notification-menu__title" title="{{ $notification['label'] }}">{{ $notification['label'] }}</strong>
                                <span>{{ $notification['event_label'] }}</span>
                                <span>{{ $notification['display_time'] }}</span>
                                <small>{{ $notification['status_label'] }}</small>
                            </span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
