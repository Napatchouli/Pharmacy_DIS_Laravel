<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['recipient_id', 'consultation_case_id', 'event', 'read_at'])]
class CaseNotification extends Model
{
    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function consultationCase(): BelongsTo
    {
        return $this->belongsTo(ConsultationCase::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query
            ->where('recipient_id', $user->id)
            ->whereHas('recipient', function (Builder $recipientQuery): void {
                $recipientQuery->where('is_active', true);
            })
            ->whereHas('consultationCase', function (Builder $caseQuery) use ($user): void {
                $caseQuery->whereNull('redacted_at');
                if (! $user->hasRole('dis')) {
                    $caseQuery->where('requester_id', $user->id);
                }
            });
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }
}
