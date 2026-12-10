<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Register extends Component
{
    public string $username = '';

    public string $display_name = '';

    public string $organization = '';

    public string $position = '';

    public string $position_other = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register(): void
    {
        try {
            $data = $this->validate([
                'username' => ['required', 'string', 'min:3', 'max:80', 'alpha_dash', 'unique:users,username'],
                'display_name' => ['required', 'string', 'max:120'],
                'organization' => ['nullable', 'string', 'max:160'],
                'position' => ['required', Rule::in(array_keys(User::POSITION_OPTIONS))],
                'position_other' => [
                    'nullable',
                    'string',
                    'max:120',
                    Rule::requiredIf(fn (): bool => $this->position === 'other'),
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if ($this->position === 'other' && trim((string) $value) === '') {
                            $fail('กรุณาระบุตำแหน่งอื่นๆ');
                        }
                    },
                ],
                'password' => ['required', 'string', 'min:6', 'confirmed'],
            ], [
                'username.unique' => 'ชื่อผู้ใช้นี้ถูกใช้งานแล้ว',
                'password.min' => 'รหัสผ่านต้องยาวอย่างน้อย 6 ตัวอักษร',
            ]);
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: 'สร้างบัญชีไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            if ($field !== null) {
                $this->dispatch('dis-focus-validation', field: $field);
            }

            throw $exception;
        }

        $data['position_other'] = $data['position'] === 'other'
            ? trim((string) ($data['position_other'] ?? ''))
            : null;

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
        session()->flash('dis_toast', [
            'type' => 'success',
            'message' => 'สร้างบัญชีสำเร็จ กำลังเปิดหน้าหลัก',
        ]);
        $this->redirectRoute('home');
    }

    public function render()
    {
        return view('livewire.auth.register')->layout('components.layouts.auth');
    }
}
