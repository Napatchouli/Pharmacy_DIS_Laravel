<?php

namespace App\Livewire\Admin;

use App\Models\AccountAudit;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Users extends Component
{
    public ?string $temporaryPassword = null;

    public ?int $temporaryPasswordUserId = null;

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function toggleActive(int $userId): void
    {
        $actor = $this->authorizeAdmin();

        DB::transaction(function () use ($actor, $userId): void {
            [$target, $activeAdminCount] = $this->lockAccountSet($userId);

            if ($target->is_active && $target->hasRole('admin') && $activeAdminCount <= 1) {
                throw ValidationException::withMessages(['account' => 'ไม่สามารถระงับ Admin คนสุดท้ายได้']);
            }

            $before = $this->snapshot($target);
            $target->is_active = ! $target->is_active;
            $target->session_version++;
            $target->save();
            $this->audit($actor, $target, $target->is_active ? 'account.reactivated' : 'account.suspended', $before, $this->snapshot($target));
        });

        $this->temporaryPassword = null;
    }

    public function toggleRole(int $userId, string $role): void
    {
        if (! in_array($role, ['admin', 'dis'], true)) {
            abort(422);
        }

        $actor = $this->authorizeAdmin();

        DB::transaction(function () use ($actor, $role, $userId): void {
            [$target, $activeAdminCount] = $this->lockAccountSet($userId);
            $hasRole = $target->hasRole($role);

            if ($role === 'admin' && $hasRole && $target->is_active && $activeAdminCount <= 1) {
                throw ValidationException::withMessages(['account' => 'ไม่สามารถถอน Admin คนสุดท้ายได้']);
            }

            $before = $this->snapshot($target);
            $roles = $target->roles ?? [];
            $target->roles = $hasRole
                ? array_values(array_diff($roles, [$role]))
                : array_values(array_unique([...$roles, $role]));
            $target->save();
            $this->audit($actor, $target, $hasRole ? "role.$role.removed" : "role.$role.granted", $before, $this->snapshot($target));
        });

        $this->temporaryPassword = null;
    }

    public function resetPassword(int $userId): void
    {
        $actor = $this->authorizeAdmin();
        $temporaryPassword = Str::random(20);

        DB::transaction(function () use ($actor, $temporaryPassword, $userId): void {
            [$target] = $this->lockAccountSet($userId);
            $before = $this->snapshot($target);
            $target->password = $temporaryPassword;
            $target->must_change_password = true;
            $target->session_version++;
            $target->save();
            $this->audit($actor, $target, 'password.reset', $before, $this->snapshot($target));
        });

        $this->temporaryPassword = $temporaryPassword;
        $this->temporaryPasswordUserId = $userId;
    }

    private function authorizeAdmin(): User
    {
        $actor = Auth::user()?->fresh();

        abort_unless($actor?->is_active && $actor->hasRole('admin'), 403);

        return $actor;
    }

    /** @return array{0: User, 1: int} */
    private function lockAccountSet(int $userId): array
    {
        $activeAdminCount = User::query()
            ->where('is_active', true)
            ->whereJsonContains('roles', 'admin')
            ->lockForUpdate()
            ->get()
            ->count();
        $target = User::query()->lockForUpdate()->findOrFail($userId);

        return [$target, $activeAdminCount];
    }

    private function snapshot(User $user): array
    {
        return [
            'roles' => $user->roles ?? [],
            'is_active' => $user->is_active,
            'must_change_password' => $user->must_change_password,
            'session_version' => $user->session_version,
        ];
    }

    private function audit(User $actor, User $subject, string $action, array $before, array $after): void
    {
        AccountAudit::create([
            'actor_id' => $actor->id,
            'subject_id' => $subject->id,
            'action' => $action,
            'before_state' => $before,
            'after_state' => $after,
        ]);
    }

    public function render()
    {
        return view('livewire.admin.users', [
            'users' => User::query()->orderBy('username')->get(),
        ])->layout('components.layouts.auth');
    }
}
