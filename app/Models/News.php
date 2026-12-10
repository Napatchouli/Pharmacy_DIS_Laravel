<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['author_id', 'revision_version', 'published_revision_id', 'status', 'first_published_at', 'redaction_key', 'redacted_by', 'redacted_at'])]
class News extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'first_published_at' => 'datetime',
            'redacted_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(NewsRevision::class)->latest('version');
    }

    public function latestRevision(): HasOne
    {
        return $this->hasOne(NewsRevision::class)->latestOfMany('version');
    }

    public function publishedRevision(): BelongsTo
    {
        return $this->belongsTo(NewsRevision::class, 'published_revision_id');
    }
}
