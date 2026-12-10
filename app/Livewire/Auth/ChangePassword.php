<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ChangePassword extends Component
{
    public string $password = '';

    public string $password_confirmation = '';

    public function save(): void
    {
        try {
            $this->validate([
                'password' => ['required', 'string', 'min:6', 'confirmed'],
            ], [
                'password.min' => 'รหัสผ่านต้องยาวอย่างน้อย 6 ตัวอักษร',
            ]);
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: 'เปลี่ยนรหัสผ่านไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            if ($field !== null) {
                $this->dispatch('dis-focus-validation', field: $field);
            }

            throw $exception;
        }

        $user = Auth::user();
        $user->update([
            'password' => $this->password,
            'must_change_password' => false,
            'session_version' => $user->session_version + 1,
        ]);

        session()->put('account_session_version', $user->session_version);

        session()->flash('dis_toast', [
            'type' => 'success',
            'message' => 'เปลี่ยนรหัสผ่านสำเร็จ กำลังเปิดหน้าหลัก',
        ]);
        $this->redirectRoute('home');
    }

    public function render()
    {
        return view('livewire.auth.change-password')->layout('components.layouts.auth');
    }
}
