<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAccountSession;
use App\Livewire\Articles\Create as ArticleCreate;
use App\Livewire\Articles\Show as ArticleShow;
use App\Models\Article;
use App\Models\ArticleReference;
use App\Models\ArticleRevision;
use App\Models\Redaction;
use App\Models\User;
use App\Services\RedactionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ArticleReferenceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_references_follow_article_revisions_and_members_see_only_published_references(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $article = $this->createDraft($dis);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Published reference article')
            ->set('body', 'Published article body')
            ->set('articleReferences', [
                ['citation' => 'Published guideline', 'url' => 'https://published.example/reference'],
                ['citation' => 'Published monograph', 'url' => ''],
            ])
            ->call('approve')
            ->assertHasNoErrors();

        $article->refresh();
        $published = $article->publishedRevision;
        $this->assertSame(2, $published->references()->count());
        $this->assertSame($dis->id, $published->author_id);
        $this->assertNotNull($published->created_at);
        $this->assertNotNull($published->approved_at);

        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Draft reference article')
            ->set('body', 'Draft article body')
            ->set('articleReferences', [
                ['citation' => 'Draft-only reference', 'url' => 'https://draft.example/reference'],
            ])
            ->call('saveDraft')
            ->assertHasNoErrors();

        $article->refresh();
        $this->assertSame(1, $article->latestRevision->references()->count());
        $this->assertSame(2, $article->publishedRevision->references()->count());

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('articles.show', ['article' => $article->id]))
            ->assertOk()
            ->assertSee('Published guideline')
            ->assertSee('Published monograph')
            ->assertDontSee('Draft-only reference')
            ->assertDontSee('https://draft.example/reference');
    }

    public function test_article_reference_text_is_required_and_zero_references_are_allowed(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $article = $this->createDraft($dis);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Invalid reference article')
            ->set('body', 'Article body')
            ->set('articleReferences', [['citation' => '   ', 'url' => 'javascript:alert(1)']])
            ->call('saveDraft')
            ->assertHasErrors(['articleReferences.0.citation', 'articleReferences.0.url']);

        $this->assertDatabaseCount('article_references', 0);

        Livewire::test(ArticleCreate::class)
            ->set('title', 'Article without references')
            ->set('body', 'Article body without references')
            ->set('articleReferences', [])
            ->call('submit')
            ->assertRedirect();

        $created = Article::query()->latest('id')->firstOrFail();
        $this->assertSame(0, $created->latestRevision->references()->count());
    }

    public function test_article_reference_stale_write_and_role_boundaries_are_enforced(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $article = $this->createDraft($dis);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $stale = Livewire::test(ArticleShow::class, ['article' => $article->id]);
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Current article')
            ->set('body', 'Current body')
            ->set('articleReferences', [['citation' => 'Current article source', 'url' => null]])
            ->call('saveDraft')
            ->assertHasNoErrors();

        $stale->set('title', 'Stale article')
            ->set('body', 'Stale body')
            ->set('articleReferences', [['citation' => 'Stale article source', 'url' => 'https://stale.example']])
            ->call('saveDraft')
            ->assertHasErrors('article');

        $this->assertSame(1, ArticleReference::query()->where('citation', 'Current article source')->count());
        $this->assertSame(0, ArticleReference::query()->where('citation', 'Stale article source')->count());

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('articles.show', ['article' => $article->id]))
            ->assertForbidden();

        $this->actingAs($admin)->withSession(['account_session_version' => $admin->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('articles.show', ['article' => $article->id]))
            ->assertForbidden();

        $component = app(ArticleShow::class);
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $component->mount($article->id);
        $dis->update(['roles' => ['requester']]);
        $component->title = 'Unauthorized article';
        $component->body = 'Should be rejected';
        $component->articleReferences = [['citation' => 'Unauthorized article source', 'url' => null]];

        try {
            $component->saveDraft();
            $this->fail('A revoked DIS account must not write article references');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_redaction_removes_article_references_and_stale_forms_cannot_restore_them(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $article = $this->createDraft($dis);
        $published = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'approved_by' => $dis->id,
            'version' => 2,
            'title' => 'Published article',
            'body_markdown' => 'Published body',
            'approved_at' => now(),
        ]);
        $published->references()->create([
            'citation' => 'Published sensitive reference',
            'url' => 'https://sensitive-published.example',
            'position' => 0,
        ]);
        $draft = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'version' => 3,
            'title' => 'Draft article',
            'body_markdown' => 'Draft body',
        ]);
        $article->update(['revision_version' => 3, 'status' => 'published', 'published_revision_id' => $published->id]);
        $draft->references()->create([
            'citation' => 'Draft sensitive reference',
            'url' => 'https://sensitive-draft.example',
            'position' => 0,
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $stale = Livewire::test(ArticleShow::class, ['article' => $article->id]);
        app(RedactionManager::class)->redactArticle($article->id, $dis);

        $this->assertDatabaseCount('article_references', 0);
        $this->assertSame(2, Redaction::query()
            ->where('target_type', ArticleRevision::class)
            ->where('field', 'references')
            ->count());

        $stale->set('title', 'Attempt to restore')
            ->set('body', 'Attempt to restore')
            ->set('articleReferences', [['citation' => 'Restored article reference', 'url' => 'https://restored.example']])
            ->call('saveDraft')
            ->assertHasErrors('article');
        $this->assertDatabaseCount('article_references', 0);

        $this->actingAs($dis)->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('articles.show', ['article' => $article->id]))
            ->assertForbidden();
    }

    private function createDraft(User $dis): Article
    {
        $article = Article::create(['author_id' => $dis->id, 'revision_version' => 1, 'status' => 'draft']);
        ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'version' => 1,
            'title' => 'Draft article',
            'body_markdown' => 'Draft content',
        ]);

        return $article->fresh();
    }
}
