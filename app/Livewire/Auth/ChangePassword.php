<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ChangePassword extends Component
{
    public string $password = '';

    public string $password_confirmation = '';

    public function save(): void
    {
        $this->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], [
            'password.min' => 'รหัสผ่านต้องยาวอย่างน้อย 12 ตัวอักษร',
        ]);

        $user = Auth::user();
        $user->update([
            'password' => $this->password,
            'must_change_password' => false,
            'session_version' => $user->session_version + 1,
        ]);

        request()->session()->put('account_session_version', $user->session_version);

        $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return view('livewire.auth.change-password')->layout('components.layouts.auth');
    }
}
