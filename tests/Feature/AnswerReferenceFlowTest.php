<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAccountSession;
use App\Livewire\Cases\Show as CaseShow;
use App\Models\CaseAnswerReference;
use App\Models\CaseAnswerRevision;
use App\Models\ConsultationCase;
use App\Models\Redaction;
use App\Models\User;
use App\Services\RedactionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AnswerReferenceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_references_follow_answer_revisions_and_requesters_see_only_approved_references(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'assignee_id' => $dis->id,
            'status' => 'in_progress',
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'Draft answer')
            ->set('answerReferences', [
                ['citation' => 'Draft-only source', 'url' => 'https://draft.example/reference'],
                ['citation' => 'Draft guideline', 'url' => ''],
            ])
            ->call('saveAnswerDraft')
            ->assertHasNoErrors();

        $draft = CaseAnswerRevision::query()->where('consultation_case_id', $case->id)->firstOrFail();
        $this->assertSame(2, $draft->references()->count());

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->assertSet('answerReferences.0.citation', 'Draft-only source');

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'Approved answer')
            ->set('answerReferences', [
                ['citation' => 'Approved source', 'url' => 'https://approved.example/reference'],
            ])
            ->call('approveAnswer')
            ->assertHasNoErrors();

        $approved = CaseAnswerRevision::query()->where('consultation_case_id', $case->id)->latest('version')->firstOrFail();
        $this->assertNotNull($approved->approved_at);
        $this->assertSame($dis->id, $approved->author_id);
        $this->assertNotNull($approved->created_at);
        $this->assertSame('Approved source', $approved->references()->firstOrFail()->citation);

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertOk()
            ->assertSee('Approved source')
            ->assertDontSee('Draft-only source')
            ->assertDontSee('Draft guideline');
    }

    public function test_reference_text_is_required_and_only_http_links_are_accepted(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['assignee_id' => $dis->id, 'status' => 'in_progress']);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'Answer with invalid reference')
            ->set('answerReferences', [['citation' => '   ', 'url' => 'javascript:alert(1)']])
            ->call('saveAnswerDraft')
            ->assertHasErrors(['answerReferences.0.citation', 'answerReferences.0.url']);

        $this->assertDatabaseCount('case_answer_references', 0);

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'Answer without references')
            ->set('answerReferences', [])
            ->call('saveAnswerDraft')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('case_answer_references', 0);
    }

    public function test_reference_stale_write_and_role_boundaries_are_enforced(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'assignee_id' => $dis->id,
            'status' => 'in_progress',
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $stale = Livewire::test(CaseShow::class, ['case' => $case->id]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('answer', 'Current answer')
            ->set('answerReferences', [['citation' => 'Current source', 'url' => null]])
            ->call('saveAnswerDraft')
            ->assertHasNoErrors();

        $stale->set('answer', 'Stale answer')
            ->set('answerReferences', [['citation' => 'Stale source', 'url' => 'https://stale.example']])
            ->call('saveAnswerDraft')
            ->assertHasErrors('answer');

        $this->assertSame(1, CaseAnswerReference::query()->where('citation', 'Current source')->count());
        $this->assertSame(0, CaseAnswerReference::query()->where('citation', 'Stale source')->count());

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertOk()
            ->assertDontSee('Current source');

        $this->actingAs($admin)->withSession(['account_session_version' => $admin->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertForbidden();

        $ownedCase = ConsultationCase::factory()->create(['requester_id' => $dis->id]);
        $component = app(CaseShow::class);
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $component->mount($ownedCase->id);
        $dis->update(['roles' => ['requester']]);
        $component->answer = 'Should be rejected';
        $component->answerReferences = [['citation' => 'Unauthorized source', 'url' => null]];

        try {
            $component->saveAnswerDraft();
            $this->fail('A revoked DIS account must not write answer references');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_redaction_removes_references_and_stale_forms_cannot_restore_them(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['assignee_id' => $dis->id, 'status' => 'in_progress']);
        $revision = CaseAnswerRevision::create([
            'consultation_case_id' => $case->id,
            'author_id' => $dis->id,
            'version' => 1,
            'body_markdown' => 'Sensitive answer body',
            'approved_at' => now(),
        ]);
        $revision->references()->create([
            'citation' => 'Sensitive reference text',
            'url' => 'https://sensitive.example',
            'position' => 0,
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $stale = Livewire::test(CaseShow::class, ['case' => $case->id]);
        app(RedactionManager::class)->redactCase($case->id, $dis);

        $this->assertDatabaseCount('case_answer_references', 0);
        $this->assertDatabaseHas('redactions', [
            'target_type' => CaseAnswerRevision::class,
            'target_id' => $revision->id,
            'field' => 'references',
        ]);

        $stale->set('answer', 'Attempt to restore')
            ->set('answerReferences', [['citation' => 'Restored reference', 'url' => 'https://restored.example']])
            ->call('saveAnswerDraft')
            ->assertHasErrors('case');
        $this->assertDatabaseCount('case_answer_references', 0);

        $this->actingAs($dis)->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertForbidden();
    }
}
