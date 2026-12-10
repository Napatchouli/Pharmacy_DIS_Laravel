<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['article_revision_id', 'citation', 'url', 'position'])]
class ArticleReference extends Model
{
    public function articleRevision(): BelongsTo
    {
        return $this->belongsTo(ArticleRevision::class, 'article_revision_id');
    }
}
