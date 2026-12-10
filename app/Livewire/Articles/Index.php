<?php

namespace App\Livewire\Articles;

use App\Models\Article;
use Livewire\Component;

class Index extends Component
{
    public string $search = '';

    public function render()
    {
        $user = auth()->user()->fresh();
        $with = ['author', 'publishedRevision.author', 'publishedRevision.keywordTags'];
        if ($user->hasRole('dis')) {
            $with = array_merge($with, ['latestRevision.author', 'latestRevision.keywordTags']);
        }
        $query = Article::query()->with($with)->latest();
        $pattern = $this->searchPattern();

        if ($user->hasRole('dis')) {
            $query->whereIn('status', ['draft', 'published'])->whereNull('redacted_at');
        } else {
            $query->where('status', 'published')->whereNotNull('published_revision_id')->whereNull('redacted_at');
        }

        if ($pattern !== null) {
            $query->where('status', 'published')
                ->whereNotNull('published_revision_id')
                ->whereNull('redacted_at')
                ->whereHas('publishedRevision', function ($revisionQuery) use ($pattern): void {
                    $revisionQuery->where(function ($searchQuery) use ($pattern): void {
                        $searchQuery->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '\\'", [$pattern])
                            ->orWhereRaw("LOWER(body_markdown) LIKE LOWER(?) ESCAPE '\\'", [$pattern]);
                    });
                });
        }

        return view('livewire.articles.index', [
            'articles' => $query->get(),
            'isDisTeam' => $user->hasRole('dis'),
            'isSearching' => $pattern !== null,
        ])->layout('components.layouts.auth');
    }

    private function searchPattern(): ?string
    {
        $term = trim($this->search);

        if ($term === '') {
            return null;
        }

        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
    }
}
