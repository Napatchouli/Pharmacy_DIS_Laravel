<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ConsultationCase;
use App\Models\KeywordTag;
use App\Models\User;
use Illuminate\Support\Collection;

class KeywordTagSearch
{
    public function articles(KeywordTag $tag, User $user): Collection
    {
        $isDisTeam = $user->is_active && $user->hasRole('dis');
        $with = ['author', 'publishedRevision.author', 'publishedRevision.keywordTags'];
        if ($isDisTeam) {
            $with = array_merge($with, ['latestRevision.author', 'latestRevision.keywordTags']);
        }

        $query = Article::query()
            ->with($with)
            ->whereNull('articles.redacted_at');

        if ($isDisTeam) {
            $query
                ->whereIn('status', ['draft', 'published'])
                ->whereHas('latestRevision', fn ($revisionQuery) => $revisionQuery
                    ->whereNull('article_revisions.redacted_at')
                    ->whereHas('keywordTags', fn ($tagQuery) => $tagQuery->whereKey($tag->id)));
        } else {
            $query
                ->where('status', 'published')
                ->whereNotNull('published_revision_id')
                ->whereHas('publishedRevision', fn ($revisionQuery) => $revisionQuery
                    ->whereNull('article_revisions.redacted_at')
                    ->whereHas('keywordTags', fn ($tagQuery) => $tagQuery->whereKey($tag->id)));
        }

        return $query->latest('articles.updated_at')->get();
    }

    public function cases(KeywordTag $tag, User $user): Collection
    {
        if (! $user->is_active || ! $user->hasRole('dis')) {
            return collect();
        }

        return ConsultationCase::query()
            ->with(['requester', 'keywordTags', 'questionTypeSelections'])
            ->whereNull('consultation_cases.redacted_at')
            ->whereHas('keywordTags', fn ($tagQuery) => $tagQuery->whereKey($tag->id))
            ->latest('consultation_cases.updated_at')
            ->get();
    }
}
