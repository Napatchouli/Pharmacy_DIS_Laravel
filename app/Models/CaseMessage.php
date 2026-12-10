<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['consultation_case_id', 'sender_id', 'body', 'redaction_key', 'redacted_by', 'redacted_at'])]
class CaseMessage extends Model
{
    protected function casts(): array
    {
        return ['redacted_at' => 'datetime'];
    }

    public function consultationCase(): BelongsTo
    {
        return $this->belongsTo(ConsultationCase::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->whereNull('revoked_at')->latest();
    }
}
