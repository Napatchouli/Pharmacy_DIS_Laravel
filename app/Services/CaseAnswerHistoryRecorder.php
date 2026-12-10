<?php

namespace App\Services;

use App\Models\CaseAnswerHistory;
use App\Models\CaseAnswerRevision;
use App\Models\ConsultationCase;
use App\Models\User;

class CaseAnswerHistoryRecorder
{
    public const REDACTED_SUBJECT = 'เคสที่ปกปิดแล้ว';

    public function recordApproval(ConsultationCase $case, CaseAnswerRevision $revision, User $actor): CaseAnswerHistory
    {
        return CaseAnswerHistory::query()->create([
            'consultation_case_id' => $case->id,
            'answer_revision_id' => $revision->id,
            'actor_id' => $actor->id,
            'username' => $actor->username,
            'action' => 'approved',
            'subject' => $case->subject,
            'occurred_at' => now(),
        ]);
    }

    public function scrubForRedaction(int $caseId): void
    {
        CaseAnswerHistory::query()
            ->where('consultation_case_id', $caseId)
            ->update(['subject' => self::REDACTED_SUBJECT]);
    }

    public function recordDeletion(ConsultationCase $case, User $actor): CaseAnswerHistory
    {
        $this->scrubForRedaction($case->id);

        return CaseAnswerHistory::query()->create([
            'consultation_case_id' => $case->id,
            'answer_revision_id' => null,
            'actor_id' => $actor->id,
            'username' => $actor->username,
            'action' => 'deleted',
            'subject' => self::REDACTED_SUBJECT,
            'occurred_at' => now(),
        ]);
    }
}
