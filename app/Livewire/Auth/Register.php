<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Register extends Component
{
    public string $username = '';

    public string $display_name = '';

    public string $organization = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register(): void
    {
        $data = $this->validate([
            'username' => ['required', 'string', 'min:3', 'max:80', 'alpha_dash', 'unique:users,username'],
            'display_name' => ['required', 'string', 'max:120'],
            'organization' => ['nullable', 'string', 'max:160'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], [
            'username.unique' => 'ชื่อผู้ใช้นี้ถูกใช้งานแล้ว',
            'password.min' => 'รหัสผ่านต้องยาวอย่างน้อย 12 ตัวอักษร',
        ]);

        $user = User::create([
            ...$data,
            'roles' => ['requester'],
            'is_active' => true,
            'must_change_password' => false,
        ]);

        Auth::login($user);
        if (request()->hasSession()) {
            request()->session()->regenerate();
            request()->session()->put('account_session_version', $user->session_version);
        }
        $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return view('livewire.auth.register')->layout('components.layouts.auth');
    }
}
