<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['attachable_type', 'attachable_id', 'uploaded_by', 'disk', 'path', 'original_name', 'mime_type', 'size', 'sha256', 'purpose', 'revoked_by', 'revoked_at', 'redaction_key', 'redacted_by', 'redacted_at'])]
class Attachment extends Model
{
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'revoked_at' => 'datetime',
            'redacted_at' => 'datetime',
        ];
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
