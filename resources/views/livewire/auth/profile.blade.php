<div class="dis-app-page dis-profile-page">
    <header class="dis-app-header">
        <div>
            <p class="dis-eyebrow">Account</p>
            <h1>โปรไฟล์ของฉัน</h1>
            <p class="dis-lede">จัดการข้อมูลส่วนตัวและรหัสผ่าน</p>
        </div>
    </header>

    <div class="dis-profile-grid">
        <section class="dis-profile-card" aria-labelledby="profile-details-heading">
            <h2 id="profile-details-heading">ข้อมูลส่วนตัว</h2>
            <p class="dis-profile-static">Username: <strong>{{ auth()->user()->username }}</strong></p>
            <form wire:submit="saveProfile" class="dis-form">
                <label for="profile-display-name">ชื่อ-นามสกุล
                    <input id="profile-display-name" wire:model="display_name" data-validation-field="display_name" type="text" autocomplete="name">
                </label>
                @error('display_name') <p class="dis-error">{{ $message }}</p> @enderror

                <label for="profile-organization">หน่วยงาน
                    <input id="profile-organization" wire:model="organization" data-validation-field="organization" type="text" autocomplete="organization">
                </label>
                @error('organization') <p class="dis-error">{{ $message }}</p> @enderror

                <label for="profile-position">ตำแหน่ง
                    <select id="profile-position" wire:model.live="position" data-validation-field="position">
                        <option value="">ยังไม่ระบุ</option>
                        @foreach (\App\Models\User::POSITION_OPTIONS as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                @error('position') <p class="dis-error">{{ $message }}</p> @enderror

                @if ($position === 'other')
                    <label for="profile-position-other">ระบุตำแหน่งอื่นๆ
                        <input id="profile-position-other" wire:model="position_other" data-validation-field="position_other" type="text" maxlength="120" autocomplete="organization-title" required>
                    </label>
                    @error('position_other') <p class="dis-error">{{ $message }}</p> @enderror
                @endif

                <button class="dis-primary-button" type="submit">บันทึกข้อมูลส่วนตัว <x-heroicon-o-check aria-hidden="true" /></button>
            </form>
        </section>

        <section class="dis-profile-card" aria-labelledby="profile-password-heading">
            <h2 id="profile-password-heading">เปลี่ยนรหัสผ่าน</h2>
            <p class="dis-panel-copy">ต้องยืนยันรหัสผ่านปัจจุบันก่อนบันทึก รหัสผ่านเดิมจะใช้เข้าสู่ระบบไม่ได้หลังเปลี่ยนสำเร็จ</p>
            <form wire:submit="changePassword" class="dis-form">
                <label for="profile-current-password">รหัสผ่านปัจจุบัน
                    <input id="profile-current-password" wire:model="current_password" data-validation-field="current_password" type="password" autocomplete="current-password">
                </label>
                @error('current_password') <p class="dis-error">{{ $message }}</p> @enderror

                <label for="profile-new-password">รหัสผ่านใหม่
                    <input id="profile-new-password" wire:model="new_password" data-validation-field="new_password" type="password" autocomplete="new-password">
                </label>
                @error('new_password') <p class="dis-error">{{ $message }}</p> @enderror

                <label for="profile-password-confirmation">ยืนยันรหัสผ่านใหม่
                    <input id="profile-password-confirmation" wire:model="password_confirmation" data-validation-field="password_confirmation" type="password" autocomplete="new-password">
                </label>

                <button class="dis-primary-button" type="submit">บันทึกรหัสผ่าน <x-heroicon-o-check aria-hidden="true" /></button>
            </form>
        </section>
    </div>
</div>
