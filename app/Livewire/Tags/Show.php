<?php

namespace App\Livewire\Tags;

use App\Models\KeywordTag;
use App\Services\KeywordTagSearch;
use Livewire\Component;

class Show extends Component
{
    public KeywordTag $tagRecord;

    public function mount(int $tag): void
    {
        $this->tagRecord = KeywordTag::query()->findOrFail($tag);
    }

    public function render()
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active, 403);

        $isDisTeam = $user->hasRole('dis');
        $search = app(KeywordTagSearch::class);
        $articles = $search->articles($this->tagRecord, $user);
        $cases = $isDisTeam ? $search->cases($this->tagRecord, $user) : collect();
        $visibleTag = $isDisTeam || $articles->isNotEmpty() ? $this->tagRecord : null;

        return view('livewire.tags.show', [
            'articles' => $articles,
            'cases' => $cases,
            'isDisTeam' => $isDisTeam,
            'visibleTag' => $visibleTag,
            'questionTypeOptions' => \App\Support\QuestionTypeCatalog::options(),
        ])->layout('components.layouts.auth');
    }
}
