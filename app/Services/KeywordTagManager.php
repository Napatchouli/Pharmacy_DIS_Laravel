<?php

namespace App\Services;

use App\Models\ArticleRevision;
use App\Models\KeywordTag;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KeywordTagManager
{
    /** @return array{name: string, normalized_name: string} */
    public function normalizedValues(string $value): array
    {
        $name = preg_replace('/\s+/u', ' ', trim($value));
        $name = is_string($name) ? $name : trim($value);

        return [
            'name' => $name,
            'normalized_name' => mb_strtolower($name, 'UTF-8'),
        ];
    }

    public function firstOrCreate(string $value): KeywordTag
    {
        $values = $this->normalizedValues($value);

        DB::table('keyword_tags')->insertOrIgnore([
            ...$values,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return KeywordTag::query()->where('normalized_name', $values['normalized_name'])->firstOrFail();
    }

    public function canonicalName(string $value): string
    {
        $values = $this->normalizedValues($value);

        return KeywordTag::query()->where('normalized_name', $values['normalized_name'])->value('name') ?? $values['name'];
    }

    /** @param array<int, string> $names */
    public function syncArticleRevision(ArticleRevision $revision, array $names): void
    {
        $tagIds = collect($names)
            ->map(fn (mixed $name): string => $this->normalizedValues((string) $name)['name'])
            ->filter()
            ->map(fn (string $name): int => $this->firstOrCreate($name)->getKey())
            ->unique()
            ->values()
            ->all();

        $revision->keywordTags()->sync($tagIds);
    }

    /** @param array<int, int> $excludedTagIds */
    public function suggestions(string $value, array $excludedTagIds = []): Collection
    {
        $values = $this->normalizedValues($value);

        if ($values['normalized_name'] === '') {
            return collect();
        }

        $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $values['normalized_name']).'%';

        $user = auth()->user()?->fresh();
        if (! $user?->is_active) {
            return collect();
        }

        $isDisTeam = $user?->is_active && $user->hasRole('dis');

        return KeywordTag::query()
            ->whereRaw("normalized_name LIKE ? ESCAPE '\\'", [$pattern])
            ->where(function ($query) use ($isDisTeam): void {
                if ($isDisTeam) {
                    $query
                        ->whereHas('consultationCases', fn ($caseQuery) => $caseQuery->whereNull('consultation_cases.redacted_at'))
                        ->orWhereHas('articleRevisions', fn ($revisionQuery) => $revisionQuery
                            ->whereNull('article_revisions.redacted_at')
                            ->whereHas('article', fn ($articleQuery) => $articleQuery
                                ->whereNull('articles.redacted_at')
                                ->whereIn('articles.status', ['draft', 'published'])));

                    return;
                }

                $query->whereHas('articleRevisions', fn ($revisionQuery) => $revisionQuery
                    ->whereNull('article_revisions.redacted_at')
                    ->whereHas('article', fn ($articleQuery) => $articleQuery
                        ->whereNull('articles.redacted_at')
                        ->where('articles.status', 'published')
                        ->whereNotNull('articles.published_revision_id')
                        ->whereColumn('articles.published_revision_id', 'article_revisions.id')));
            })
            ->when($excludedTagIds !== [], fn ($query) => $query->whereNotIn('keyword_tags.id', $excludedTagIds))
            ->orderBy('name')
            ->limit(8)
            ->get();
    }
}
