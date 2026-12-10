<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

#[Fillable(['name', 'normalized_name'])]
class KeywordTag extends Model
{
    public function consultationCases(): MorphToMany
    {
        return $this->morphedByMany(ConsultationCase::class, 'taggable', 'keyword_taggables', 'keyword_tag_id', 'taggable_id');
    }

    public function articleRevisions(): MorphToMany
    {
        return $this->morphedByMany(ArticleRevision::class, 'taggable', 'keyword_taggables', 'keyword_tag_id', 'taggable_id');
    }
}
