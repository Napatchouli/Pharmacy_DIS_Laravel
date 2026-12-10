<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['case_answer_revision_id', 'citation', 'url', 'position'])]
class CaseAnswerReference extends Model
{
    public function answerRevision(): BelongsTo
    {
        return $this->belongsTo(CaseAnswerRevision::class, 'case_answer_revision_id');
    }
}
