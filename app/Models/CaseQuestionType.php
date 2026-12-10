<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['consultation_case_id', 'type', 'other_detail'])]
class CaseQuestionType extends Model
{
    protected $table = 'consultation_case_question_types';

    public function consultationCase(): BelongsTo
    {
        return $this->belongsTo(ConsultationCase::class);
    }
}
