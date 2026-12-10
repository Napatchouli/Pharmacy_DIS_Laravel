<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['username', 'display_name', 'organization', 'position', 'position_other', 'password', 'roles', 'is_active', 'must_change_password', 'session_version'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const POSITION_OPTIONS = [
        'physician' => 'แพทย์',
        'pharmacist' => 'เภสัชกร',
        'nurse' => 'พยาบาล',
        'student' => 'นักศึกษา',
        'other' => 'อื่นๆ',
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'roles' => 'array',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'session_version' => 'integer',
        ];
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles ?? [], true);
    }

    public function positionLabel(): string
    {
        if ($this->position === 'other' && filled($this->position_other)) {
            return 'อื่นๆ: '.$this->position_other;
        }

        return self::POSITION_OPTIONS[$this->position] ?? 'ไม่ระบุตำแหน่ง';
    }

    public function consultationCases(): HasMany
    {
        return $this->hasMany(ConsultationCase::class, 'requester_id');
    }
}
