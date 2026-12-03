<div class="dis-auth-grid dis-auth-grid-single">
    <div class="dis-auth-panel dis-panel-narrow">
        <p class="dis-panel-kicker">ขั้นตอนแรก</p>
        <h1>ตั้งรหัสผ่านใหม่</h1>
        <p class="dis-panel-copy">เพื่อความปลอดภัย บัญชีเริ่มต้นต้องตั้งรหัสผ่านส่วนตัวก่อนเข้าใช้งาน</p>
        <form wire:submit="save" class="dis-form">
            <label>รหัสผ่านใหม่ <input wire:model="password" type="password" autocomplete="new-password" autofocus></label>
            @error('password') <p class="dis-error">{{ $message }}</p> @enderror
            <label>ยืนยันรหัสผ่านใหม่ <input wire:model="password_confirmation" type="password" autocomplete="new-password"></label>
            <button class="dis-primary-button" type="submit">บันทึกรหัสผ่าน <span aria-hidden="true">→</span></button>
        </form>
    </div>
</div>
