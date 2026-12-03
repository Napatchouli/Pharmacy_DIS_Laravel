<div class="dis-auth-grid dis-auth-grid-single">
    <div class="dis-auth-panel dis-panel-wide">
        <p class="dis-panel-kicker">สร้างบัญชีผู้ใช้</p>
        <h1>เข้าร่วมพื้นที่ DIS</h1>
        <p class="dis-panel-copy">บัญชีใหม่เริ่มต้นเป็นผู้ถาม และเข้าถึงได้หลังเข้าสู่ระบบผ่านเครือข่ายโรงพยาบาล</p>
        <form wire:submit="register" class="dis-form dis-form-two-col">
            <label>ชื่อผู้ใช้ <input wire:model="username" type="text" autocomplete="username"></label>
            @error('username') <p class="dis-error">{{ $message }}</p> @enderror
            <label>ชื่อที่แสดง <input wire:model="display_name" type="text" autocomplete="name"></label>
            @error('display_name') <p class="dis-error">{{ $message }}</p> @enderror
            <label>หน่วยงาน <input wire:model="organization" type="text" autocomplete="organization"></label>
            @error('organization') <p class="dis-error">{{ $message }}</p> @enderror
            <div></div>
            <label>รหัสผ่าน <input wire:model="password" type="password" autocomplete="new-password"></label>
            @error('password') <p class="dis-error">{{ $message }}</p> @enderror
            <label>ยืนยันรหัสผ่าน <input wire:model="password_confirmation" type="password" autocomplete="new-password"></label>
            <div class="dis-form-actions"><button class="dis-primary-button" type="submit">สร้างบัญชี <span aria-hidden="true">→</span></button></div>
        </form>
        <p class="dis-auth-switch">มีบัญชีแล้ว? <a href="{{ route('login') }}">เข้าสู่ระบบ</a></p>
    </div>
</div>
