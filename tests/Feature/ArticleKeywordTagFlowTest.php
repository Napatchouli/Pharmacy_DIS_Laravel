<?php

namespace Tests\Feature;

use App\Livewire\Articles\Create as ArticleCreate;
use App\Livewire\Articles\Index as ArticleIndex;
use App\Livewire\Articles\Show as ArticleShow;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\KeywordTag;
use App\Models\Redaction;
use App\Models\User;
use App\Services\KeywordTagManager;
use App\Services\RedactionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleKeywordTagFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dis_can_save_multiple_tags_on_a_published_article_revision_and_members_can_read_them(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $article = $this->createDraft($dis);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Tagged published article')
            ->set('body', 'Published content')
            ->call('addTag', 'warfarin')
            ->call('addTag', 'vancomycin')
            ->call('approve')
            ->assertHasNoErrors();

        $article->refresh();
        $publishedRevision = $article->publishedRevision;
        $this->assertSame(
            ['vancomycin', 'warfarin'],
            $publishedRevision->keywordTags()->orderBy('name')->pluck('name')->all(),
        );
        $this->assertSame(
            ['warfarin'],
            app(KeywordTagManager::class)->suggestions('war')->pluck('name')->all(),
        );

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('articles.show', ['article' => $article->id]))
            ->assertOk()
            ->assertSee('vancomycin')
            ->assertSee('warfarin');
    }

    public function test_new_draft_tags_do_not_change_the_published_revision_seen_by_members(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $article = $this->createDraft($dis);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Published tagged article')
            ->set('body', 'Published body')
            ->call('addTag', 'published-tag')
            ->call('approve')
            ->assertHasNoErrors();

        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Draft tagged article')
            ->set('body', 'Draft body')
            ->call('removeTag', 'published-tag')
            ->call('addTag', 'draft-only')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $article->refresh();
        $this->assertSame(['published-tag'], $article->publishedRevision->keywordTags()->pluck('name')->all());
        $this->assertSame(['draft-only'], $article->latestRevision->keywordTags()->pluck('name')->all());

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('articles.show', ['article' => $article->id]))
            ->assertSee('published-tag')
            ->assertDontSee('draft-only');
        Livewire::test(ArticleIndex::class)
            ->set('search', 'Draft tagged article')
            ->assertDontSee('draft-only');
    }

    public function test_article_create_persists_tags_on_the_first_revision(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleCreate::class)
            ->set('title', 'First tagged article')
            ->set('body', 'First body')
            ->call('addTag', 'Warfarin')
            ->call('addTag', 'vancomycin')
            ->call('submit')
            ->assertRedirect();

        $revision = ArticleRevision::query()->latest('id')->firstOrFail();
        $this->assertSame(['Warfarin', 'vancomycin'], $revision->keywordTags()->orderBy('name')->pluck('name')->all());
    }

    public function test_only_active_dis_can_open_article_revision_tag_editor(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $article = $this->createDraft($dis);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware()->get(route('articles.show', ['article' => $article->id]))->assertForbidden();

        $this->actingAs($admin)->withSession(['account_session_version' => $admin->session_version]);
        $this->withoutMiddleware()->get(route('articles.show', ['article' => $article->id]))->assertForbidden();

        $dis->update(['roles' => ['requester']]);
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $this->withoutMiddleware()->get(route('articles.show', ['article' => $article->id]))->assertForbidden();

        $this->assertDatabaseMissing('keyword_tags', ['normalized_name' => 'blocked-tag']);
    }

    public function test_redacting_article_detaches_tags_from_each_revision_but_keeps_shared_tag_elsewhere(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $article = $this->createDraft($dis);
        $publishedRevision = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'approved_by' => $dis->id,
            'version' => 2,
            'title' => 'Published article',
            'body_markdown' => 'Published body',
            'approved_at' => now(),
        ]);
        $article->update(['revision_version' => 2, 'status' => 'published', 'published_revision_id' => $publishedRevision->id]);

        $otherArticle = $this->createDraft($dis);
        $sharedTag = app(KeywordTagManager::class)->firstOrCreate('shared-article-tag');
        $article->revisions()->get()->each(fn (ArticleRevision $revision) => $revision->keywordTags()->syncWithoutDetaching([$sharedTag->id]));
        $otherArticle->latestRevision->keywordTags()->syncWithoutDetaching([$sharedTag->id]);

        app(RedactionManager::class)->redactArticle($article->id, $dis);

        $this->assertSame(0, $article->fresh()->revisions()->with('keywordTags')->get()->sum(fn (ArticleRevision $revision): int => $revision->keywordTags->count()));
        $this->assertSame(['shared-article-tag'], $otherArticle->fresh()->latestRevision->keywordTags()->pluck('name')->all());
        $this->assertSame(2, Redaction::query()->where('target_type', ArticleRevision::class)->where('field', 'keyword_tags')->count());
        $this->assertSame(1, KeywordTag::query()->where('normalized_name', 'shared-article-tag')->count());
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
