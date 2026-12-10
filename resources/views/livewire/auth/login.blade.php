<div class="dis-auth-grid">
    <div class="dis-auth-copy">
        <p class="dis-eyebrow">โรงพยาบาล</p>
        <h1>ศูนย์เภสัชสารสนเทศ</h1>
        <p class="dis-lede">สำหรับถาม-ตอบข้อมูลยา และอ่านบทความต่างๆ</p>
    </div>
    <div class="dis-auth-panel">
        <p class="dis-panel-kicker">เข้าสู่ระบบ</p>
        <h2>ยินดีต้อนรับ</h2>
        <form wire:submit="login" class="dis-form">
            <label for="login-username">Username<input id="login-username" wire:model="username" type="text" autocomplete="username" autofocus></label>
            @error('username') <p class="dis-error">{{ $message }}</p> @enderror
            <label for="login-password">Password <input id="login-password" wire:model="password" type="password" autocomplete="current-password"></label>
            @error('password') <p class="dis-error">{{ $message }}</p> @enderror
            <label class="dis-check"><input wire:model="remember" type="checkbox"> จดจำการเข้าสู่ระบบบนอุปกรณ์นี้</label>
            <button class="dis-primary-button" type="submit">เข้าสู่ระบบ <x-heroicon-o-arrow-right aria-hidden="true" /></button>
        </form>
        <p class="dis-auth-switch">ยังไม่มีบัญชี? <a href="{{ route('register') }}">สมัครสมาชิก</a></p>
    </div>
</div>
