<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['author_id', 'revision_version', 'published_revision_id', 'status', 'redaction_key', 'redacted_by', 'redacted_at'])]
class Article extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['redacted_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)->latest('version');
    }

    public function latestRevision(): HasOne
    {
        return $this->hasOne(ArticleRevision::class)->latestOfMany('version');
    }

    public function publishedRevision(): BelongsTo
    {
        return $this->belongsTo(ArticleRevision::class, 'published_revision_id');
    }
}
