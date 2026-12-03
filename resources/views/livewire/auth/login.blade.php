<div class="dis-auth-grid">
    <div class="dis-auth-copy">
        <p class="dis-eyebrow">โรงพยาบาล / เครือข่ายภายใน</p>
        <h1>เริ่มต้นคำตอบยาที่เชื่อถือได้</h1>
        <p class="dis-lede">พื้นที่ทำงานสำหรับทีม DIS และผู้ถามภายในโรงพยาบาล ข้อมูลเคสเป็นส่วนตัวและเข้าถึงได้เฉพาะผู้เกี่ยวข้อง</p>
        <div class="dis-scope-note"><span aria-hidden="true">↳</span><span>ใช้งานผ่าน LAN หรือ VPN ของโรงพยาบาล</span></div>
    </div>
    <div class="dis-auth-panel">
        <p class="dis-panel-kicker">เข้าสู่ระบบ</p>
        <h2>ยินดีต้อนรับกลับ</h2>
        <p class="dis-panel-copy">ใช้บัญชีของคุณเพื่อดูและติดตามงาน DIS</p>
        <form wire:submit="login" class="dis-form">
            <label>ชื่อผู้ใช้ <input wire:model="username" type="text" autocomplete="username" autofocus></label>
            @error('username') <p class="dis-error">{{ $message }}</p> @enderror
            <label>รหัสผ่าน <input wire:model="password" type="password" autocomplete="current-password"></label>
            @error('password') <p class="dis-error">{{ $message }}</p> @enderror
            <label class="dis-check"><input wire:model="remember" type="checkbox"> จดจำการเข้าสู่ระบบบนอุปกรณ์นี้</label>
            <button class="dis-primary-button" type="submit">เข้าสู่ระบบ <span aria-hidden="true">→</span></button>
        </form>
        <p class="dis-auth-switch">ยังไม่มีบัญชี? <a href="{{ route('register') }}">สมัครสมาชิก</a></p>
    </div>
</div>
