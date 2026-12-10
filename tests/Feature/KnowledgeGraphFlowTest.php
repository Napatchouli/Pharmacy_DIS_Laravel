<?php

namespace Tests\Feature;

use App\Livewire\Graph\Index as GraphIndex;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ConsultationCase;
use App\Models\KeywordTag;
use App\Models\User;
use App\Services\KnowledgeGraphBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class KnowledgeGraphFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_knowledge_graph_nav_link_is_visible_only_to_dis_users(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('home'))
            ->assertSee('Knowledge Graph')
            ->assertSee(route('graph.index'), false)
            ->assertSee('Dashboard')
            ->assertSee(route('dashboard'), false);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('home'))
            ->assertDontSee('Knowledge Graph')
            ->assertDontSee(route('graph.index'), false)
            ->assertDontSee('Dashboard')
            ->assertDontSee(route('dashboard'), false);
    }

    public function test_dis_graph_contains_published_articles_cases_tags_and_question_types_without_private_bodies(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create([
            'subject' => 'Vancomycin dosing case',
            'question' => 'PRIVATE QUESTION MUST NOT BE SENT TO GRAPH',
        ]);
        $tag = KeywordTag::create(['name' => 'vancomycin', 'normalized_name' => 'vancomycin']);
        $case->keywordTags()->attach($tag);
        DB::table('consultation_case_question_types')->insert([
            'consultation_case_id' => $case->id,
            'type' => 'dosage_administration',
            'other_detail' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $article = Article::create(['author_id' => $dis->id, 'revision_version' => 1, 'status' => 'published']);
        $revision = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'approved_by' => $dis->id,
            'version' => 1,
            'title' => 'Vancomycin article',
            'body_markdown' => 'Private article body is not graph data',
            'approved_at' => now(),
        ]);
        $article->update(['published_revision_id' => $revision->id]);
        $revision->keywordTags()->attach($tag);
        $revision->questionTypeSelections()->create(['type' => 'dosage_administration']);
        $revision->questionTypeSelections()->create([
            'type' => 'other',
            'other_detail' => 'PRIVATE OTHER DETAIL MUST NOT BE SENT TO GRAPH',
        ]);

        $graph = app(KnowledgeGraphBuilder::class)->build();
        $nodeIds = collect($graph['nodes'])->pluck('id')->all();
        $this->assertContains('case-'.$case->id, $nodeIds);
        $this->assertContains('article-'.$article->id, $nodeIds);
        $this->assertContains('tag-'.$tag->id, $nodeIds);
        $this->assertContains('question-type-dosage_administration', $nodeIds);
        $this->assertNotContains('PRIVATE QUESTION MUST NOT BE SENT TO GRAPH', collect($graph['nodes'])->pluck('label')->all());
        $this->assertNotContains('PRIVATE OTHER DETAIL MUST NOT BE SENT TO GRAPH', collect($graph['nodes'])->pluck('label')->all());
        $this->assertTrue(collect($graph['edges'])->contains(fn (array $edge): bool => $edge['source'] === 'case-'.$case->id && $edge['target'] === 'tag-'.$tag->id));
        $this->assertTrue(collect($graph['edges'])->contains(fn (array $edge): bool => $edge['source'] === 'article-'.$article->id && $edge['target'] === 'tag-'.$tag->id));

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(GraphIndex::class)
            ->assertSee('class="dis-app-page dis-workspace-page dis-graph-page"', false)
            ->assertSee('Vancomycin dosing case')
            ->assertSee('Vancomycin article')
            ->assertSee(route('cases.show', ['case' => $case->id]))
            ->assertSee(route('articles.show', ['article' => $article->id]))
            ->assertDontSee('PRIVATE QUESTION MUST NOT BE SENT TO GRAPH')
            ->assertDontSee('Private article body is not graph data');
    }

    public function test_graph_excludes_drafts_redacted_articles_and_non_dis_users(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $suspended = User::factory()->create(['roles' => ['requester', 'dis'], 'is_active' => false]);
        $revoked = User::factory()->create(['roles' => ['requester', 'dis']]);
        $draft = Article::create(['author_id' => $dis->id, 'revision_version' => 1, 'status' => 'draft']);
        ArticleRevision::create([
            'article_id' => $draft->id,
            'author_id' => $dis->id,
            'version' => 1,
            'title' => 'Draft must stay hidden',
            'body_markdown' => 'draft',
        ]);

        foreach ([$member, $admin, $suspended] as $user) {
            $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);
            $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
                ->get(route('graph.index'))
                ->assertForbidden();
        }

        $this->actingAs($revoked)->withSession(['account_session_version' => $revoked->session_version]);
        $revoked->update(['roles' => ['requester']]);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('graph.index'))
            ->assertForbidden();

        Auth::logout();
        $this->get(route('graph.index'))->assertRedirect(route('login'));

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(GraphIndex::class)->assertDontSee('Draft must stay hidden');
    }
}
