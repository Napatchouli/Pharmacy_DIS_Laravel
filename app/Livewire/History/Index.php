<?php

namespace App\Livewire\History;

use App\Models\ArticleHistory;
use App\Models\CaseAnswerHistory;
use App\Models\NewsHistory;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorizeDis();
    }

    public function render()
    {
        $this->authorizeDis();

        return view('livewire.history.index', [
            'articleHistories' => ArticleHistory::query()
                ->latest('occurred_at')
                ->latest('id')
                ->paginate(10, pageName: 'articlesPage'),
            'caseAnswerHistories' => CaseAnswerHistory::query()
                ->latest('occurred_at')
                ->latest('id')
                ->paginate(10, pageName: 'answersPage'),
            'newsHistories' => NewsHistory::query()
                ->latest('occurred_at')
                ->latest('id')
                ->paginate(10, pageName: 'newsPage'),
        ])->layout('components.layouts.auth');
    }

    private function authorizeDis(): User
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        return $user;
    }
}
