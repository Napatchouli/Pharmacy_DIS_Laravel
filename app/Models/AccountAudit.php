<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountAudit extends Model
{
    protected $fillable = [
        'actor_id',
        'subject_id',
        'action',
        'before_state',
        'after_state',
    ];

    protected function casts(): array
    {
        return [
            'before_state' => 'array',
            'after_state' => 'array',
        ];
    }
}
