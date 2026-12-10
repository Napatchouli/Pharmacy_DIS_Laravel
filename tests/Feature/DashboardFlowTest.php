<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Models\ConsultationCase;
use App\Models\User;
use App\Services\DashboardMetrics;
use App\Http\Middleware\EnsureAccountSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_metrics_share_the_submission_period_and_exclude_deleted_or_redacted_cases(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Bangkok'));
        $requester = User::factory()->create();

        $januaryNormal = $this->createCase($requester, Carbon::create(2024, 1, 31, 23, 59, 59, 'Asia/Bangkok'));
        $this->addQuestionTypes($januaryNormal, ['interaction', 'identification']);

        $januaryUrgent = $this->createCase($requester, Carbon::create(2024, 1, 1, 8, 0, 0, 'Asia/Bangkok'), ['priority' => 'urgent']);
        $this->addQuestionTypes($januaryUrgent, ['interaction']);

        $noType = $this->createCase($requester, Carbon::create(2024, 1, 15, 8, 0, 0, 'Asia/Bangkok'));
        $this->createCase($requester, Carbon::create(2024, 2, 1, 0, 0, 0, 'Asia/Bangkok'));
        $this->createCase($requester, Carbon::create(2024, 1, 20, 8, 0, 0, 'Asia/Bangkok'), ['status' => 'deleted']);
        $this->createCase($requester, Carbon::create(2024, 1, 21, 8, 0, 0, 'Asia/Bangkok'), ['redacted_at' => Carbon::create(2024, 1, 22, 8, 0, 0, 'Asia/Bangkok')]);

        $metrics = app(DashboardMetrics::class)->summarize(2024, 1);

        $this->assertSame(3, $metrics['total']);
        $this->assertSame(['normal' => 2, 'urgent' => 1], $metrics['priority']);
        $this->assertSame(
            [
                ['type' => 'interaction', 'label' => 'Interaction', 'count' => 2],
                ['type' => 'identification', 'label' => 'Identification', 'count' => 1],
            ],
            $metrics['question_types'],
        );
        $this->assertNotSame($januaryNormal->id, $noType->id);

        $yearMetrics = app(DashboardMetrics::class)->summarize(2024, '');
        $this->assertSame(4, $yearMetrics['total']);
        $this->assertSame(['normal' => 3, 'urgent' => 1], $yearMetrics['priority']);
    }

    public function test_dashboard_response_time_uses_the_oldest_non_redacted_approved_answer_once_per_case(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Bangkok'));
        $requester = User::factory()->create();
        $case = $this->createCase($requester, Carbon::create(2024, 1, 31, 23, 30, 0, 'Asia/Bangkok'), ['priority' => 'urgent']);
        $first = $case->answerRevisions()->create([
            'author_id' => $requester->id,
            'version' => 1,
            'body_markdown' => 'first approved answer',
            'approved_at' => Carbon::create(2024, 2, 1, 0, 30, 0, 'Asia/Bangkok')->utc(),
        ]);
        $case->answerRevisions()->create([
            'author_id' => $requester->id,
            'version' => 2,
            'body_markdown' => 'later approved answer',
            'approved_at' => Carbon::create(2024, 2, 1, 2, 30, 0, 'Asia/Bangkok')->utc(),
        ]);

        $normal = $this->createCase($requester, Carbon::create(2024, 1, 10, 8, 0, 0, 'Asia/Bangkok'));
        $normal->answerRevisions()->create([
            'author_id' => $requester->id,
            'version' => 1,
            'body_markdown' => 'normal answer',
            'approved_at' => Carbon::create(2024, 1, 10, 9, 30, 0, 'Asia/Bangkok')->utc(),
        ]);

        $withoutAnswer = $this->createCase($requester, Carbon::create(2024, 1, 12, 8, 0, 0, 'Asia/Bangkok'));
        $withoutAnswer->answerRevisions()->create([
            'author_id' => $requester->id,
            'version' => 1,
            'body_markdown' => 'draft only',
            'approved_at' => null,
        ]);

        $metrics = app(DashboardMetrics::class)->summarize(2024, 1);

        $this->assertSame(3, $metrics['total']);
        $this->assertSame(1, $metrics['response_times']['normal']['sample_count']);
        $this->assertSame(5400, $metrics['response_times']['normal']['average_seconds']);
        $this->assertSame(1, $metrics['response_times']['urgent']['sample_count']);
        $this->assertSame(3600, $metrics['response_times']['urgent']['average_seconds']);

        $first->forceFill(['redacted_at' => Carbon::create(2024, 2, 2, 0, 0, 0, 'Asia/Bangkok')->utc()])->save();
        $metricsAfterRedaction = app(DashboardMetrics::class)->summarize(2024, 1);

        $this->assertSame(10800, $metricsAfterRedaction['response_times']['urgent']['average_seconds']);
    }

    public function test_dashboard_filter_changes_all_metrics_and_shows_empty_response_data_separately_from_zero(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Bangkok'));
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $requester = User::factory()->create();
        $this->createCase($requester, Carbon::create(2024, 1, 10, 8, 0, 0, 'Asia/Bangkok'));
        $this->createCase($requester, Carbon::create(2024, 2, 10, 8, 0, 0, 'Asia/Bangkok'), ['priority' => 'urgent']);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(DashboardIndex::class)
            ->set('year', '2024')
            ->set('month', '2')
            ->assertSee('2024')
            ->assertSee('ไม่มีข้อมูล')
            ->assertSee('เร่งด่วน');
    }

    public function test_dashboard_defaults_to_the_current_bangkok_month(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Bangkok'));
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);

        Livewire::actingAs($dis)
            ->test(DashboardIndex::class)
            ->assertSet('year', '2026')
            ->assertSet('month', '12');
    }

    public function test_dashboard_is_restricted_to_active_dis_users_and_keeps_session_guard(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $suspended = User::factory()->create(['roles' => ['requester', 'dis'], 'is_active' => false]);
        $revoked = User::factory()->create(['roles' => ['requester', 'dis']]);

        foreach ([$member, $admin, $suspended] as $user) {
            $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);
            $this->withoutMiddleware(EnsureAccountSession::class)
                ->get(route('dashboard'))
                ->assertForbidden();
        }

        $this->actingAs($revoked)->withSession(['account_session_version' => $revoked->session_version]);
        $revoked->update(['roles' => ['requester']]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('dashboard'))
            ->assertForbidden();

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version - 1]);
        $staleResponse = $this->get(route('dashboard'));
        $this->assertContains($staleResponse->status(), [401, 302]);

        Auth::logout();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    private function createCase(User $requester, Carbon $createdAt, array $attributes = []): ConsultationCase
    {
        $storedAt = $createdAt->copy()->utc();

        return ConsultationCase::factory()->create(array_merge([
            'requester_id' => $requester->id,
            'created_at' => $storedAt,
            'updated_at' => $storedAt,
        ], $attributes));
    }

    /** @param array<int, string> $types */
    private function addQuestionTypes(ConsultationCase $case, array $types): void
    {
        foreach ($types as $type) {
            $case->questionTypeSelections()->create(['type' => $type]);
        }
    }
}
