<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['consultation_case_id', 'author_id', 'version', 'body_markdown', 'approved_at', 'redaction_key', 'redacted_by', 'redacted_at'])]
class CaseAnswerRevision extends Model
{
    public $timestamps = false;

    protected $casts = ['created_at' => 'datetime', 'approved_at' => 'datetime', 'redacted_at' => 'datetime'];

    public function consultationCase(): BelongsTo
    {
        return $this->belongsTo(ConsultationCase::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->whereNull('revoked_at')->latest();
    }

    public function references(): HasMany
    {
        return $this->hasMany(CaseAnswerReference::class)->orderBy('position')->orderBy('id');
    }
}
