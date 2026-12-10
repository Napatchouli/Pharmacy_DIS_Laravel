<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['news_id', 'author_id', 'approved_by', 'version', 'title', 'body_markdown', 'cover_attachment_id', 'approved_at', 'redacted_at'])]
class NewsRevision extends Model
{
    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'redacted_at' => 'datetime',
        ];
    }

    public function news(): BelongsTo
    {
        return $this->belongsTo(News::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function coverAttachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class, 'cover_attachment_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->whereNull('revoked_at')->latest();
    }

    public function fileAttachments(): MorphMany
    {
        return $this->attachments()->where('purpose', 'attachment');
    }
}
