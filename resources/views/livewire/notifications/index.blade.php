<div class="dis-app-page" data-ui wire:key="notification-root">
    <header class="dis-app-header">
        <div>
            <p class="dis-eyebrow">การแจ้งเตือนภายในเว็บ</p>
            <h1>แจ้งเตือน</h1>
            <p class="dis-lede">แสดงเฉพาะเหตุการณ์ของเคสที่บัญชีนี้ยังมีสิทธิ์เข้าถึง ไม่มีการส่งออกนอกระบบหรือรับประกันเวลาตอบ</p>
        </div>
        <div class="dis-app-actions">
            <a class="dis-secondary-button" href="{{ route('home') }}">กลับหน้าหลัก</a>
        </div>
    </header>

    <p class="dis-search-meta" role="status">ยังไม่อ่าน {{ $unreadCount }} รายการ · แสดงล่าสุดไม่เกิน 50 รายการ</p>

    @if ($notifications->isEmpty())
        <section class="dis-empty-state">
            <h2>ยังไม่มีแจ้งเตือน</h2>
            <p>เมื่อมีเหตุการณ์ของเคสที่เกี่ยวข้อง ระบบจะแสดงรายการนี้ภายในเว็บ</p>
        </section>
    @else
        <section class="dis-notification-list" aria-label="รายการแจ้งเตือน">
            @foreach ($notifications as $notification)
                <article class="dis-notification-row {{ $notification->isUnread() ? 'is-unread' : '' }}">
                    <div>
                        <p class="dis-notification-kicker">{{ \App\Support\DateTimeDisplay::format($notification->created_at) }}</p>
                        <h2>{{ app(\App\Services\NotificationMenuService::class)->subjectLabel($notification) }}</h2>
                        <p class="dis-notification-event">{{ app(\App\Services\NotificationMenuService::class)->eventLabel($notification->event) }}</p>
                        <p>{{ $notification->isUnread() ? 'ยังไม่ได้อ่าน' : 'อ่านแล้ว' }} · เปิดเคสเพื่อตรวจข้อมูลตามสิทธิ์ปัจจุบัน</p>
                    </div>
                    <button
                        class="dis-primary-button dis-notification-open"
                        type="button"
                        aria-label="เปิดเคส {{ app(\App\Services\NotificationMenuService::class)->subjectLabel($notification) }}"
                        wire:click="open({{ $notification->id }})"
                    >
                        <x-heroicon-o-arrow-top-right-on-square aria-hidden="true" />
                        <span>เปิดเคส</span>
                    </button>
                </article>
            @endforeach
        </section>
    @endif
</div>
