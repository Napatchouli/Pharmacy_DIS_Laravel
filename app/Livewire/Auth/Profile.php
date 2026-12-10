<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Profile extends Component
{
    public string $display_name = '';

    public string $organization = '';

    public ?string $position = null;

    public ?string $position_other = null;

    public string $current_password = '';

    public string $new_password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = $this->activeUser();

        if ($user->must_change_password) {
            $this->redirectRoute('password.change');

            return;
        }

        $this->display_name = $user->display_name;
        $this->organization = $user->organization ?? '';
        $this->position = $user->position;
        $this->position_other = $user->position_other;
    }

    public function saveProfile(): void
    {
        $this->position = filled($this->position) ? $this->position : null;
        $this->position_other = filled($this->position_other) ? $this->position_other : null;

        try {
            $data = $this->validate([
                'display_name' => ['required', 'string', 'max:120'],
                'organization' => ['nullable', 'string', 'max:160'],
                'position' => ['nullable', Rule::in(array_keys(User::POSITION_OPTIONS))],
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
            ], [
                'display_name.required' => 'กรุณาระบุชื่อ-นามสกุล',
                'position_other.required' => 'กรุณาระบุตำแหน่งอื่นๆ',
            ]);
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: 'บันทึกข้อมูลส่วนตัวไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            if ($field !== null) {
                $this->dispatch('dis-focus-validation', field: $field);
            }

            throw $exception;
        }

        $position = $data['position'] ?: null;
        $positionOther = $position === 'other'
            ? trim((string) ($data['position_other'] ?? ''))
            : null;

        $this->activeUser()->update([
            'display_name' => trim($data['display_name']),
            'organization' => filled($data['organization']) ? trim((string) $data['organization']) : null,
            'position' => $position,
            'position_other' => $positionOther ?: null,
        ]);

        $this->position = $position;
        $this->position_other = $positionOther ?: null;
        $this->dispatch('dis-toast', type: 'success', message: 'บันทึกข้อมูลส่วนตัวสำเร็จ');
    }

    public function changePassword(): void
    {
        try {
            $this->validate([
                'current_password' => ['required', 'string'],
                'new_password' => ['required', 'string', 'min:6', 'same:password_confirmation'],
            ], [
                'current_password.required' => 'กรุณาระบุรหัสผ่านปัจจุบัน',
                'new_password.required' => 'กรุณาระบุรหัสผ่านใหม่',
                'new_password.min' => 'รหัสผ่านต้องยาวอย่างน้อย 6 ตัวอักษร',
                'new_password.same' => 'การยืนยันรหัสผ่านไม่ตรงกัน',
            ]);
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: 'เปลี่ยนรหัสผ่านไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            if ($field !== null) {
                $this->dispatch('dis-focus-validation', field: $field);
            }

            throw $exception;
        }

        $user = $this->activeUser();
        if (! Hash::check($this->current_password, $user->password)) {
            $message = 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
            $this->dispatch('dis-toast', type: 'error', message: 'เปลี่ยนรหัสผ่านไม่สำเร็จ กรุณาตรวจสอบข้อมูล');

            throw ValidationException::withMessages(['current_password' => $message]);
        }

        $sessionVersion = DB::transaction(function () use ($user): int {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $nextSessionVersion = $lockedUser->session_version + 1;
            $lockedUser->update([
                'password' => $this->new_password,
                'must_change_password' => false,
                'session_version' => $nextSessionVersion,
            ]);

            return $nextSessionVersion;
        });

        session()->put('account_session_version', $sessionVersion);
        $this->reset(['current_password', 'new_password', 'password_confirmation']);
        $this->dispatch('dis-toast', type: 'success', message: 'เปลี่ยนรหัสผ่านสำเร็จ');
    }

    private function activeUser(): User
    {
        $user = Auth::user()?->fresh();

        abort_unless($user instanceof User && $user->is_active, 403);

        return $user;
    }

    public function render()
    {
        return view('livewire.auth.profile')->layout('components.layouts.auth');
    }
}
