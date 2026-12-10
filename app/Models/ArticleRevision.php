<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

#[Fillable(['article_id', 'author_id', 'approved_by', 'version', 'title', 'body_markdown', 'approved_at', 'redaction_key', 'redacted_by', 'redacted_at'])]
class ArticleRevision extends Model
{
    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'redacted_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->whereNull('revoked_at')->latest();
    }

    public function keywordTags(): MorphToMany
    {
        return $this->morphToMany(KeywordTag::class, 'taggable', 'keyword_taggables', 'taggable_id', 'keyword_tag_id');
    }

    public function references(): HasMany
    {
        return $this->hasMany(ArticleReference::class)->orderBy('position')->orderBy('id');
    }

    public function questionTypeSelections(): HasMany
    {
        return $this->hasMany(ArticleQuestionType::class)->oldest('id');
    }
}
