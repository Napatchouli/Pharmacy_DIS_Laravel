<?php

namespace App\Livewire\Graph;

use App\Services\KnowledgeGraphBuilder;
use Livewire\Component;

class Index extends Component
{
    public function mount(): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);
    }

    public function render()
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        return view('livewire.graph.index', [
            'graph' => app(KnowledgeGraphBuilder::class)->build(),
        ])->layout('components.layouts.auth');
    }
}
