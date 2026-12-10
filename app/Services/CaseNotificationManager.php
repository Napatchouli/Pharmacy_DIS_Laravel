<?php

namespace App\Services;

use App\Models\CaseNotification;
use App\Models\ConsultationCase;
use App\Models\User;

class CaseNotificationManager
{
    public function newQuestion(ConsultationCase $case): void
    {
        User::query()
            ->where('is_active', true)
            ->whereJsonContains('roles', 'dis')
            ->pluck('id')
            ->each(fn (int $userId) => $this->create($userId, $case, 'new_question'));
    }

    public function assignment(ConsultationCase $case, User $assignee): void
    {
        if ($assignee->is_active && $assignee->hasRole('dis')) {
            $this->create($assignee->id, $case, 'assignment');
        }
    }

    public function answer(ConsultationCase $case): void
    {
        $requester = $case->requester()->first();

        if ($requester?->is_active) {
            $this->create($requester->id, $case, 'answer');
        }
    }

    private function create(int $recipientId, ConsultationCase $case, string $event): void
    {
        CaseNotification::create([
            'recipient_id' => $recipientId,
            'consultation_case_id' => $case->id,
            'event' => $event,
        ]);
    }
}
