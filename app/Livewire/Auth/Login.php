<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Login extends Component
{
    public string $username = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $this->validate([
            'username' => ['required', 'string'],
                'password' => ['required', 'string', 'min:6'],
        ], [
            'username.required' => 'กรุณาระบุชื่อผู้ใช้',
                'password.required' => 'กรุณาระบุรหัสผ่าน',
                'password.min' => 'รหัสผ่านต้องยาวอย่างน้อย 6 ตัวอักษร',
        ]);

        if (! Auth::attempt([
            'username' => $this->username,
            'password' => $this->password,
            'is_active' => true,
        ], $this->remember)) {
            throw ValidationException::withMessages([
                'username' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง หรือบัญชีถูกระงับ',
            ]);
        }

        if (request()->hasSession()) {
            request()->session()->regenerate();
            request()->session()->put('account_session_version', Auth::user()->session_version);
        }
        $user = Auth::user();

        $this->redirectRoute($user?->must_change_password ? 'password.change' : 'home');
    }

    public function render()
    {
        return view('livewire.auth.login')->layout('components.layouts.auth');
    }
}
