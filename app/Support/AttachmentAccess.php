<?php

namespace App\Support;

use App\Models\ArticleRevision;
use App\Models\Attachment;
use App\Models\CaseAnswerRevision;
use App\Models\CaseMessage;
use App\Models\ConsultationCase;
use App\Models\NewsRevision;
use App\Models\User;

final class AttachmentAccess
{
    public static function canView(Attachment $attachment, User $user): bool
    {
        if (! $user->is_active || $attachment->revoked_at !== null) {
            return false;
        }

        $owner = $attachment->attachable;

        if ($owner instanceof ArticleRevision) {
            $article = $owner->article;

            return $owner->redacted_at === null
                && $article?->redacted_at === null
                && in_array($article?->status, ['draft', 'published'], true)
                && ($user->hasRole('dis') || ($article?->status === 'published' && $article->published_revision_id === $owner->id));
        }

        if ($owner instanceof NewsRevision) {
            $news = $owner->news;

            return $owner->redacted_at === null
                && $news?->redacted_at === null
                && in_array($news?->status, ['draft', 'published'], true)
                && ($user->hasRole('dis') || ($news?->status === 'published' && $news->published_revision_id === $owner->id));
        }

        return self::canViewCaseOwner($owner, $user);
    }

    private static function canViewCaseOwner(mixed $owner, User $user): bool
    {
        if ($owner instanceof ConsultationCase) {
            return $owner->redacted_at === null && ($user->hasRole('dis') || $owner->requester_id === $user->id);
        }

        if ($owner instanceof CaseMessage || $owner instanceof CaseAnswerRevision) {
            return $owner->redacted_at === null && self::canViewCaseOwner($owner->consultationCase, $user);
        }

        return false;
    }
}
