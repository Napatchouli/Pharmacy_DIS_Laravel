<?php

namespace Tests\Feature;

use App\Livewire\Cases\Show as CaseShow;
use App\Models\ConsultationCase;
use App\Models\KeywordTag;
use App\Models\Redaction;
use App\Models\User;
use App\Services\RedactionLedger;
use App\Services\RedactionManager;
use App\Services\KeywordTagManager;
use App\Http\Middleware\EnsureAccountSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class KeywordTagFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_dis_can_add_and_remove_multiple_tags_that_persist_after_reload(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create();

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('tagSearch', 'vancomycin')
            ->call('addTag')
            ->assertHasNoErrors()
            ->set('tagSearch', 'warfarin')
            ->call('addTag')
            ->assertHasNoErrors();

        $case->refresh();
        $this->assertSame(['vancomycin', 'warfarin'], $case->keywordTags()->orderBy('name')->pluck('name')->all());

        $reloaded = Livewire::test(CaseShow::class, ['case' => $case->id])
            ->assertSee('vancomycin')
            ->assertSee('warfarin');

        $reloaded->call('removeTag', KeywordTag::query()->where('name', 'vancomycin')->value('id'))
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('keyword_taggables', [
            'keyword_tag_id' => KeywordTag::query()->where('name', 'vancomycin')->value('id'),
            'taggable_type' => ConsultationCase::class,
            'taggable_id' => $case->id,
        ]);
        $this->assertDatabaseHas('keyword_taggables', [
            'keyword_tag_id' => KeywordTag::query()->where('name', 'warfarin')->value('id'),
            'taggable_type' => ConsultationCase::class,
            'taggable_id' => $case->id,
        ]);
    }

    public function test_tag_names_are_case_insensitive_and_shared_between_cases(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $first = ConsultationCase::factory()->create();
        $second = ConsultationCase::factory()->create();

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(CaseShow::class, ['case' => $first->id])
            ->set('tagSearch', 'Warfarin')
            ->call('addTag')
            ->assertHasNoErrors();
        Livewire::test(CaseShow::class, ['case' => $second->id])
            ->set('tagSearch', 'warfarin')
            ->call('addTag')
            ->assertHasNoErrors();

        $this->assertSame(1, KeywordTag::query()->where('normalized_name', 'warfarin')->count());
        $this->assertSame(2, \DB::table('keyword_taggables')->where('keyword_tag_id', KeywordTag::query()->where('normalized_name', 'warfarin')->value('id'))->count());
    }

    public function test_requester_admin_suspended_dis_and_guest_cannot_read_or_write_case_tags(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $suspendedDis = User::factory()->create(['roles' => ['requester', 'dis'], 'is_active' => false]);
        $case = ConsultationCase::factory()->create(['requester_id' => $owner->id]);
        $tag = KeywordTag::create(['name' => 'vancomycin', 'normalized_name' => 'vancomycin']);
        $case->keywordTags()->attach($tag);

        $this->actingAs($owner)->withSession(['account_session_version' => $owner->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])->assertDontSee('vancomycin');
        $component = app(CaseShow::class);
        $component->mount($case->id);
        $component->tagSearch = 'warfarin';
        try {
            $component->addTag();
            $this->fail('A requester must not write case tags');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        foreach ([$admin, $suspendedDis] as $user) {
            $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);
            $this->withoutMiddleware(EnsureAccountSession::class)
                ->get(route('cases.show', ['case' => $case->id]))
                ->assertForbidden();
        }

        auth()->logout();
        $this->get(route('cases.show', ['case' => $case->id]))->assertRedirect(route('login'));
        $this->assertDatabaseMissing('keyword_tags', ['name' => 'warfarin']);
    }

    public function test_redacting_a_case_detaches_tags_records_ledger_and_blocks_stale_write(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create();
        $tag = KeywordTag::create(['name' => 'sensitive-tag', 'normalized_name' => 'sensitive-tag']);
        $case->keywordTags()->attach($tag);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $stale = Livewire::test(CaseShow::class, ['case' => $case->id]);

        app(RedactionManager::class)->redactCase($case->id, $dis);

        $this->assertDatabaseMissing('keyword_taggables', [
            'keyword_tag_id' => $tag->id,
            'taggable_type' => ConsultationCase::class,
            'taggable_id' => $case->id,
        ]);
        $this->assertDatabaseHas('redactions', [
            'target_type' => ConsultationCase::class,
            'target_id' => $case->id,
            'field' => 'keyword_tags',
        ]);
        $ledgerPath = tempnam(sys_get_temp_dir(), 'dis-redaction-ledger-');
        $payload = app(RedactionLedger::class)->export($ledgerPath);
        $this->assertTrue(collect($payload['records'])->contains(fn (array $record): bool => $record['field'] === 'keyword_tags'));
        @unlink($ledgerPath);

        $stale->set('tagSearch', 'sensitive-tag')->call('addTag')->assertHasErrors('case');
        $this->assertDatabaseMissing('keyword_taggables', [
            'taggable_type' => ConsultationCase::class,
            'taggable_id' => $case->id,
        ]);
        $this->assertCount(0, app(KeywordTagManager::class)->suggestions('sensitive'));
        $this->assertSame(1, Redaction::query()->where('target_type', ConsultationCase::class)->where('target_id', $case->id)->where('field', 'keyword_tags')->count());
    }

    public function test_existing_untagged_case_can_still_be_closed(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['status' => 'in_progress']);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->assertHasNoErrors()
            ->call('closeCase')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('consultation_cases', ['id' => $case->id, 'status' => 'closed']);
    }
}
