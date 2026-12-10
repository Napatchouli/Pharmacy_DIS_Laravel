<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['article_revision_id', 'type', 'other_detail'])]
class ArticleQuestionType extends Model
{
    public function articleRevision(): BelongsTo
    {
        return $this->belongsTo(ArticleRevision::class);
    }
}
