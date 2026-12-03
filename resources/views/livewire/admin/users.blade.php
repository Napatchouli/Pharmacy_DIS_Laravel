<div class="dis-auth-body">
    <main class="dis-auth-frame">
        <section class="dis-auth-sheet">
            <div class="dis-brand-lockup">
                <a class="dis-brand-mark" href="{{ route('dashboard') }}">DIS</a>
                <span>Drug Information Service</span>
                <form method="post" action="{{ route('logout') }}" style="margin-left:auto">@csrf<button class="dis-link-button" type="submit">ออกจากระบบ</button></form>
            </div>
            <div class="dis-admin-page">
                <p class="dis-eyebrow">การดูแลระบบ</p>
                <h1>บัญชีผู้ใช้งาน</h1>
                <p class="dis-lede">จัดการสถานะและบทบาทจากข้อมูลปัจจุบัน โดยไม่ลบบัญชีหรือประวัติการทำรายการ</p>

                @error('account')<p class="dis-error" role="alert">{{ $message }}</p>@enderror

                @if ($temporaryPassword)
                    <div class="dis-temporary-password" role="status">
                        <strong>รหัสผ่านชั่วคราวสำหรับ {{ $users->firstWhere('id', $temporaryPasswordUserId)?->display_name }}</strong>
                        <code>{{ $temporaryPassword }}</code>
                        <span>แสดงครั้งนี้เท่านั้น และผู้ใช้ต้องเปลี่ยนก่อนเข้าหน้าธุรกิจ</span>
                    </div>
                @endif

                <div class="dis-account-list" data-ui="account-table">
                    @foreach ($users as $user)
                        <article class="dis-account-row">
                            <div>
                                <div class="dis-account-name">{{ $user->display_name }} <span class="dis-account-username">{{ '@'.$user->username }}</span></div>
                                <div class="dis-account-meta">{{ $user->organization ?: 'ไม่ระบุหน่วยงาน' }} · {{ $user->is_active ? 'ใช้งานอยู่' : 'ระงับแล้ว' }}</div>
                                <div class="dis-role-list">
                                    @foreach ($user->roles ?? [] as $role)<span>{{ $role }}</span>@endforeach
                                </div>
                            </div>
                            <div class="dis-account-actions">
                                <button wire:click="toggleRole({{ $user->id }}, 'dis')" wire:confirm="ยืนยันการเปลี่ยนสิทธิ์ DIS ของบัญชีนี้" type="button">{{ $user->hasRole('dis') ? 'ถอน DIS' : 'ให้ DIS' }}</button>
                                <button wire:click="toggleRole({{ $user->id }}, 'admin')" wire:confirm="ยืนยันการเปลี่ยนสิทธิ์ Admin ของบัญชีนี้" type="button">{{ $user->hasRole('admin') ? 'ถอน Admin' : 'ให้ Admin' }}</button>
                                <button wire:click="toggleActive({{ $user->id }})" wire:confirm="ยืนยันการเปลี่ยนสถานะบัญชีนี้" type="button">{{ $user->is_active ? 'ระงับบัญชี' : 'เปิดใช้งาน' }}</button>
                                <button wire:click="resetPassword({{ $user->id }})" wire:confirm="สร้างรหัสผ่านชั่วคราวใหม่ให้บัญชีนี้" type="button">ตั้งรหัสชั่วคราว</button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    </main>
</div>
