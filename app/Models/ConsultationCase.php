<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

#[Fillable(['requester_id', 'assignee_id', 'subject', 'question', 'context', 'priority', 'status', 'answer_version', 'redaction_key', 'redacted_by', 'redacted_at'])]
class ConsultationCase extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['redacted_at' => 'datetime'];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CaseMessage::class)->oldest();
    }

    public function assignmentEvents(): HasMany
    {
        return $this->hasMany(CaseAssignmentEvent::class)->latest();
    }

    public function answerRevisions(): HasMany
    {
        return $this->hasMany(CaseAnswerRevision::class)->latest('version');
    }

    /**
     * Approved, non-redacted answer metadata for case-list attribution.
     *
     * The list selects only attribution columns from this relation and takes
     * the first row (ordered by approval time), so private bodies and drafts
     * are never hydrated there.
     */
    public function visibleApprovedAnswerRevisions(): HasMany
    {
        return $this->hasMany(CaseAnswerRevision::class)
            ->whereNotNull('approved_at')
            ->whereNull('redacted_at')
            ->latest('approved_at')
            ->latest('id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->whereNull('revoked_at')->latest();
    }

    public function keywordTags(): MorphToMany
    {
        return $this->morphToMany(KeywordTag::class, 'taggable', 'keyword_taggables', 'taggable_id', 'keyword_tag_id');
    }

    public function questionTypeSelections(): HasMany
    {
        return $this->hasMany(CaseQuestionType::class)->oldest('id');
    }
}
