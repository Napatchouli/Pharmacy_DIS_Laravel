<?php

namespace App\Livewire\News;

use App\Models\News;
use Livewire\Component;

class Index extends Component
{
    public string $search = '';

    public function render()
    {
        $user = auth()->user()->fresh();
        $isDisTeam = $user->is_active && $user->hasRole('dis');
        $with = [
            'author',
            'publishedRevision.author',
            'publishedRevision.coverAttachment',
            'publishedRevision.fileAttachments',
        ];
        if ($isDisTeam) {
            $with = array_merge($with, [
                'latestRevision.author',
                'latestRevision.coverAttachment',
                'latestRevision.fileAttachments',
            ]);
        }

        $query = News::query()->with($with)->whereNull('redacted_at');
        if ($isDisTeam) {
            $query->whereIn('status', ['draft', 'published'])->latest('updated_at')->latest('id');
            $relation = 'latestRevision';
        } else {
            $query->where('status', 'published')->whereNotNull('published_revision_id')->latest('first_published_at')->latest('id');
            $relation = 'publishedRevision';
        }

        if (($pattern = $this->searchPattern()) !== null) {
            $query->whereHas($relation, function ($revisionQuery) use ($pattern): void {
                $revisionQuery->where(function ($searchQuery) use ($pattern): void {
                    $searchQuery->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '\\'", [$pattern])
                        ->orWhereRaw("LOWER(body_markdown) LIKE LOWER(?) ESCAPE '\\'", [$pattern]);
                });
            });
        }

        return view('livewire.news.index', [
            'newsItems' => $query->get(),
            'isDisTeam' => $isDisTeam,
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
