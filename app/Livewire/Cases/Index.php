<?php

namespace App\Livewire\Cases;

use App\Models\ConsultationCase;
use App\Support\QuestionTypeCatalog;
use Livewire\Component;

class Index extends Component
{
    private const CASE_STATUSES = ['pending', 'in_progress', 'answered', 'closed'];

    private const KANBAN_PAGE_SIZE = 8;

    public string $search = '';

    public string $status = 'all';

    public string $questionTypeFilter = 'all';

    public string $view = 'table';

    /** @var array<string, int> */
    public array $kanbanLimits = [
        'pending' => self::KANBAN_PAGE_SIZE,
        'in_progress' => self::KANBAN_PAGE_SIZE,
        'answered' => self::KANBAN_PAGE_SIZE,
        'closed' => self::KANBAN_PAGE_SIZE,
    ];

    public function mount(): void
    {
        $user = auth()->user()?->fresh();
        $isDisTeam = $user?->is_active && $user->hasRole('dis');
        $search = request()->query('search');
        $status = request()->query('status');
        $questionTypeFilter = request()->query('question_type');
        $view = request()->query('view');

        if (is_string($search)) {
            $this->search = mb_substr(trim($search), 0, 200);
        }

        if (is_string($status) && in_array($status, ['all', 'pending', 'in_progress', 'answered', 'closed'], true)) {
            $this->status = $status;
        }

        if (is_string($questionTypeFilter) && ( $questionTypeFilter === 'all' || QuestionTypeCatalog::isValid($questionTypeFilter))) {
            $this->questionTypeFilter = $questionTypeFilter;
        }

        $this->view = $isDisTeam && is_string($view) && in_array($view, ['kanban', 'table'], true)
            ? $view
            : ($isDisTeam ? 'kanban' : 'table');
    }

    public function loadMore(string $status): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        if ($this->view !== 'kanban' || ! array_key_exists($status, $this->kanbanLimits)) {
            return;
        }

        $this->kanbanLimits[$status] += self::KANBAN_PAGE_SIZE;
    }

    public function render()
    {
        $user = auth()->user()->fresh();
        $isDisTeam = $user->is_active && $user->hasRole('dis');
        $this->view = $isDisTeam && $this->view === 'kanban' ? 'kanban' : 'table';
        $pattern = $this->searchPattern();
        $query = $this->filteredQuery($user, $isDisTeam, true);
        $hasFilters = $pattern !== null
            || $this->status !== 'all'
            || ($isDisTeam && $this->questionTypeFilter !== 'all');

        $cases = collect();
        $kanbanColumns = [];
        $totalCaseCount = 0;

        if ($this->view === 'kanban') {
            $kanbanColumns = $this->buildKanbanColumns($user, $isDisTeam);
            $totalCaseCount = collect($kanbanColumns)->sum('count');
        } else {
            $cases = $query->latest('consultation_cases.updated_at')->latest('consultation_cases.id')->get();
            $totalCaseCount = $cases->count();
        }

        return view('livewire.cases.index', [
            'cases' => $cases,
            'kanbanColumns' => $kanbanColumns,
            'totalCaseCount' => $totalCaseCount,
            'isDisTeam' => $isDisTeam,
            'isSearching' => $pattern !== null,
            'hasFilters' => $hasFilters,
            'questionTypeOptions' => QuestionTypeCatalog::options(),
        ])->layout('components.layouts.auth');
    }

    private function filteredQuery($user, bool $isDisTeam, bool $includeTableRelations = false)
    {
        $query = ConsultationCase::query()
            ->whereNull('consultation_cases.redacted_at')
            ->where('consultation_cases.status', '!=', 'deleted')
            ->with(['assignee:id,display_name']);

        if ($includeTableRelations) {
            $query->with([
                'requester:id,display_name',
                'visibleApprovedAnswerRevisions' => function ($revisionQuery): void {
                    $revisionQuery->select([
                        'case_answer_revisions.id',
                        'case_answer_revisions.consultation_case_id',
                        'case_answer_revisions.author_id',
                        'case_answer_revisions.approved_at',
                    ]);
                },
                'visibleApprovedAnswerRevisions.author:id,display_name',
            ]);
        }

        if (! $isDisTeam) {
            $query->where('requester_id', $user->id);
        } else {
            if ($includeTableRelations) {
                $query->with(['questionTypeSelections', 'keywordTags']);
            }

            if (QuestionTypeCatalog::isValid($this->questionTypeFilter)) {
                $query->whereHas('questionTypeSelections', function ($typeQuery): void {
                    $typeQuery->where('type', $this->questionTypeFilter);
                });
            }
        }

        if (in_array($this->status, self::CASE_STATUSES, true)) {
            $query->where('consultation_cases.status', $this->status);
        }

        if (($pattern = $this->searchPattern()) !== null) {
            $query->where(function ($searchQuery) use ($pattern): void {
                $searchQuery->whereRaw("LOWER(subject) LIKE LOWER(?) ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("LOWER(question) LIKE LOWER(?) ESCAPE '\\'", [$pattern])
                    ->orWhereRaw("LOWER(context) LIKE LOWER(?) ESCAPE '\\'", [$pattern])
                    ->orWhereHas('messages', function ($messageQuery) use ($pattern): void {
                        $messageQuery->whereRaw("LOWER(body) LIKE LOWER(?) ESCAPE '\\'", [$pattern]);
                    });
            });
        }

        return $query;
    }

    /** @return array<string, array{label: string, cases: \Illuminate\Database\Eloquent\Collection, count: int, hasMore: bool}> */
    private function buildKanbanColumns($user, bool $isDisTeam): array
    {
        $labels = [
            'pending' => 'รอรับงาน',
            'in_progress' => 'กำลังดำเนินการ',
            'answered' => 'ตอบแล้ว',
            'closed' => 'ปิดเคส',
        ];
        $columns = [];

        foreach (self::CASE_STATUSES as $status) {
            $query = $this->filteredQuery($user, $isDisTeam)
                ->where('consultation_cases.status', $status);
            $count = (clone $query)->count();
            $limit = max(1, (int) ($this->kanbanLimits[$status] ?? self::KANBAN_PAGE_SIZE));

            if ($status === 'pending') {
                $query->orderByRaw("CASE WHEN priority = 'urgent' THEN 0 ELSE 1 END")
                    ->oldest('consultation_cases.created_at')
                    ->oldest('consultation_cases.id');
            } else {
                $query->latest('consultation_cases.updated_at')
                    ->latest('consultation_cases.id');
            }

            $columns[$status] = [
                'label' => $labels[$status],
                'cases' => $query->limit($limit)->get(),
                'count' => $count,
                'hasMore' => $count > $limit,
            ];
        }

        return $columns;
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
