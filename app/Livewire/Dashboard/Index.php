<?php

namespace App\Livewire\Dashboard;

use App\Services\DashboardMetrics;
use App\Support\DateTimeDisplay;
use Illuminate\Support\Carbon;
use Livewire\Component;

class Index extends Component
{
    public string $year = '';

    public string $month = '';

    protected $queryString = [
        'year' => ['except' => ''],
        'month' => ['except' => ''],
    ];

    public function mount(): void
    {
        $this->authorizeDis();
        $now = Carbon::now(DateTimeDisplay::TIMEZONE);
        $requestedYear = request()->query('year');
        $requestedMonth = request()->query('month');

        $this->year = is_scalar($requestedYear) && (string) $requestedYear !== ''
            ? (string) $requestedYear
            : (string) $now->year;
        $this->month = $requestedMonth === null
            ? (string) $now->month
            : (is_scalar($requestedMonth) && in_array((string) $requestedMonth, ['all', ...array_map('strval', range(1, 12))], true)
                ? (string) $requestedMonth
                : (string) $now->month);
    }

    public function render()
    {
        $this->authorizeDis();
        $metrics = app(DashboardMetrics::class);

        return view('livewire.dashboard.index', [
            'dashboard' => $metrics->summarize($this->year, $this->month),
            'availableYears' => $metrics->availableYears(),
            'formatDuration' => fn (?int $seconds): string => $metrics->formatDuration($seconds),
        ])->layout('components.layouts.auth');
    }

    private function authorizeDis(): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);
    }
}
