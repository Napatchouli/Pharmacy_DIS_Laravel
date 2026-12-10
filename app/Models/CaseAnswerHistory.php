<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['consultation_case_id', 'answer_revision_id', 'actor_id', 'username', 'action', 'subject', 'occurred_at'])]
class CaseAnswerHistory extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function consultationCase(): BelongsTo
    {
        return $this->belongsTo(ConsultationCase::class);
    }

    public function answerRevision(): BelongsTo
    {
        return $this->belongsTo(CaseAnswerRevision::class, 'answer_revision_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
