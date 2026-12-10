<div class="dis-auth-grid dis-auth-grid-single">
    <div class="dis-auth-panel dis-panel-wide">
        <p class="dis-panel-kicker">สร้างบัญชีผู้ใช้</p>
        <h1>สมัครเพื่อเข้าใช้งาน</h1>
        <form wire:submit="register" class="dis-form dis-form-two-col">
            <label for="register-username">Username <input id="register-username" wire:model="username" data-validation-field="username" type="text" autocomplete="username"></label>
            @error('username') <p class="dis-error">{{ $message }}</p> @enderror
            <label for="register-display-name">ชื่อ-นามสกุล <input id="register-display-name" wire:model="display_name" data-validation-field="display_name" type="text" autocomplete="name"></label>
            @error('display_name') <p class="dis-error">{{ $message }}</p> @enderror
            <label for="register-position">ตำแหน่ง
                <select id="register-position" wire:model.live="position" data-validation-field="position" required>
                    <option value="">เลือกตำแหน่ง</option>
                    @foreach (\App\Models\User::POSITION_OPTIONS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            @error('position') <p class="dis-error">{{ $message }}</p> @enderror
            @if ($position === 'other')
                <label for="register-position-other">ระบุตำแหน่งอื่นๆ
                    <input id="register-position-other" wire:model="position_other" data-validation-field="position_other" type="text" maxlength="120" autocomplete="organization-title" required>
                </label>
                @error('position_other') <p class="dis-error">{{ $message }}</p> @enderror
            @endif
            <label for="register-organization">หน่วยงาน <input id="register-organization" wire:model="organization" data-validation-field="organization" type="text" autocomplete="organization"></label>
            @error('organization') <p class="dis-error">{{ $message }}</p> @enderror
            <label for="register-password">รหัสผ่าน <input id="register-password" wire:model="password" data-validation-field="password" type="password" autocomplete="new-password"></label>
            @error('password') <p class="dis-error">{{ $message }}</p> @enderror
            <label for="register-password-confirmation">ยืนยันรหัสผ่าน <input id="register-password-confirmation" wire:model="password_confirmation" data-validation-field="password_confirmation" type="password" autocomplete="new-password"></label>
            <div class="dis-form-actions"><button class="dis-primary-button" type="submit">สร้างบัญชี <x-heroicon-o-arrow-right aria-hidden="true" /></button></div>
        </form>
        <p class="dis-auth-switch">มีบัญชีแล้ว? <a href="{{ route('login') }}">เข้าสู่ระบบ</a></p>
    </div>
</div>
