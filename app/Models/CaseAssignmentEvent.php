<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['consultation_case_id', 'actor_id', 'assignee_id', 'event'])]
class CaseAssignmentEvent extends Model
{
    public $timestamps = false;

    protected $casts = ['created_at' => 'datetime'];

    public function consultationCase(): BelongsTo
    {
        return $this->belongsTo(ConsultationCase::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
