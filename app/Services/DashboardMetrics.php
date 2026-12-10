<?php

namespace App\Services;

use App\Models\ConsultationCase;
use App\Support\DateTimeDisplay;
use App\Support\QuestionTypeCatalog;
use Illuminate\Support\Carbon;

final class DashboardMetrics
{
    /**
     * @return array{year: int, month: int|null, start: Carbon, end: Carbon, label: string}
     */
    public function period(int|string|null $year = null, int|string|null $month = null): array
    {
        $now = Carbon::now(DateTimeDisplay::TIMEZONE);
        $yearValue = filter_var($year, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]);
        $yearValue = $yearValue === false ? $now->year : (int) $yearValue;

        $monthValue = filter_var($month, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
        $monthValue = $month === null || $month === '' || $month === 'all' || $month === 0 || $month === '0'
            ? null
            : ($monthValue === false ? null : (int) $monthValue);

        $start = Carbon::create($yearValue, $monthValue ?? 1, 1, 0, 0, 0, DateTimeDisplay::TIMEZONE);
        $end = $monthValue === null ? $start->copy()->addYear() : $start->copy()->addMonth();

        return [
            'year' => $yearValue,
            'month' => $monthValue,
            'start' => $start,
            'end' => $end,
            'label' => $monthValue === null
                ? 'ทั้งปี '.$yearValue
                : $start->translatedFormat('F').' '.$yearValue,
        ];
    }

    /**
     * @return array<int, int>
     */
    public function availableYears(): array
    {
        $now = Carbon::now(DateTimeDisplay::TIMEZONE);
        $minimum = ConsultationCase::query()->min('created_at');
        $minimumYear = $minimum === null
            ? $now->year
            : Carbon::parse((string) $minimum)->setTimezone(DateTimeDisplay::TIMEZONE)->year;

        return range(max(2000, $now->year), min($now->year, $minimumYear), -1);
    }

    /**
     * @return array{
     *     period: array{year: int, month: int|null, label: string},
     *     total: int,
     *     priority: array{normal: int, urgent: int},
     *     question_types: array<int, array{type: string, label: string, count: int}>,
     *     response_times: array{normal: array{label: string, sample_count: int, average_seconds: int|null}, urgent: array{label: string, sample_count: int, average_seconds: int|null}}
     * }
     */
    public function summarize(int|string|null $year = null, int|string|null $month = null): array
    {
        $period = $this->period($year, $month);
        $questionTypeOptions = QuestionTypeCatalog::options();
        $questionTypeCounts = array_fill_keys(array_keys($questionTypeOptions), 0);
        $priorityCounts = ['normal' => 0, 'urgent' => 0];
        $responseSeconds = [
            'normal' => ['total' => 0, 'count' => 0],
            'urgent' => ['total' => 0, 'count' => 0],
        ];

        $cases = ConsultationCase::query()
            ->select(['id', 'priority', 'created_at'])
            ->whereNull('redacted_at')
            ->where('status', '!=', 'deleted')
            ->where('created_at', '>=', $period['start']->copy()->utc())
            ->where('created_at', '<', $period['end']->copy()->utc())
            ->with([
                'questionTypeSelections:id,consultation_case_id,type',
                'answerRevisions' => function ($query): void {
                    $query->reorder()
                        ->select(['id', 'consultation_case_id', 'approved_at', 'redacted_at'])
                        ->whereNotNull('approved_at')
                        ->whereNull('redacted_at')
                        ->orderBy('approved_at')
                        ->orderBy('id');
                },
            ])
            ->get();

        foreach ($cases as $case) {
            $priority = $case->priority === 'urgent' ? 'urgent' : 'normal';
            $priorityCounts[$priority]++;

            foreach ($case->questionTypeSelections->pluck('type')->unique() as $type) {
                if (array_key_exists($type, $questionTypeCounts)) {
                    $questionTypeCounts[$type]++;
                }
            }

            $firstApprovedAnswer = $case->answerRevisions->first();
            if ($firstApprovedAnswer === null || $case->created_at === null || $firstApprovedAnswer->approved_at === null) {
                continue;
            }

            $seconds = max(0, (int) $case->created_at->diffInSeconds($firstApprovedAnswer->approved_at, false));
            $responseSeconds[$priority]['total'] += $seconds;
            $responseSeconds[$priority]['count']++;
        }

        $questionTypes = collect($questionTypeCounts)
            ->filter(fn (int $count): bool => $count > 0)
            ->sortDesc()
            ->map(fn (int $count, string $type): array => [
                'type' => $type,
                'label' => $questionTypeOptions[$type],
                'count' => $count,
            ])
            ->values()
            ->all();

        $responseTimes = [];
        foreach (['normal' => 'ปกติ', 'urgent' => 'เร่งด่วน'] as $priority => $label) {
            $sampleCount = $responseSeconds[$priority]['count'];
            $responseTimes[$priority] = [
                'label' => $label,
                'sample_count' => $sampleCount,
                'average_seconds' => $sampleCount > 0
                    ? (int) round($responseSeconds[$priority]['total'] / $sampleCount)
                    : null,
            ];
        }

        return [
            'period' => [
                'year' => $period['year'],
                'month' => $period['month'],
                'label' => $period['label'],
            ],
            'total' => $cases->count(),
            'priority' => $priorityCounts,
            'question_types' => $questionTypes,
            'response_times' => $responseTimes,
        ];
    }

    public function formatDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return 'ไม่มีข้อมูล';
        }

        if ($seconds < 60) {
            return 'น้อยกว่า 1 นาที';
        }

        $minutes = intdiv($seconds, 60);
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours === 0) {
            return $minutes.' นาที';
        }

        return $remainingMinutes === 0
            ? $hours.' ชม.'
            : $hours.' ชม. '.$remainingMinutes.' นาที';
    }
}
