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
use App\Services\ArticleDeletionManager;
use App\Services\AttachmentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dis_can_create_a_private_draft_and_members_cannot_open_it(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleCreate::class)
            ->set('title', 'Draft article')
            ->set('body', '# Private draft')
            ->call('submit')
            ->assertSessionHas('dis_toast', [
                'type' => 'success',
                'message' => 'บันทึกฉบับร่างสำเร็จ กำลังเปิดบทความ',
            ])
            ->assertRedirect();

        $article = Article::query()->firstOrFail();
        $this->assertDatabaseHas('article_revisions', ['article_id' => $article->id, 'version' => 1, 'approved_at' => null]);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware()->get(route('articles.show', ['article' => $article->id]))->assertForbidden();
        Livewire::test(ArticleIndex::class)->assertDontSee('Draft article');
    }

    public function test_dis_can_self_approve_and_members_can_read_only_published_content(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $article = $this->createDraft($dis);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Published article')
            ->set('body', '# Published content\n\n**Safe**')
            ->call('approve')
            ->assertHasNoErrors()
            ->assertDispatched('dis-toast');

        $article->refresh();
        $this->assertSame('published', $article->status);
        $this->assertNotNull($article->published_revision_id);
        $this->assertDatabaseHas('article_revisions', ['article_id' => $article->id, 'approved_by' => $dis->id, 'version' => 2]);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware()->get(route('articles.show', ['article' => $article->id]))
            ->assertOk()
            ->assertSee('Published article')
            ->assertSee('Published content');
    }

    public function test_published_revision_remains_visible_while_dis_edits_a_new_draft(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $article = $this->publishArticle($dis);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Unpublished update')
            ->set('body', 'New draft content')
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertDispatched('dis-toast');

        $article->refresh();
        $this->assertSame('published', $article->status);
        $this->assertSame(2, $article->publishedRevision->version);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware()->get(route('articles.show', ['article' => $article->id]))
            ->assertSee('Published article')
            ->assertSee('Published content')
            ->assertDontSee('Unpublished update')
            ->assertDontSee('New draft content');
    }

    public function test_stale_article_revision_cannot_overwrite_newer_work(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $article = $this->createDraft($dis);
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        $stale = Livewire::test(ArticleShow::class, ['article' => $article->id]);
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Newer')
            ->set('body', 'Newer body')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $stale->set('title', 'Stale')->set('body', 'Stale body')
            ->call('saveDraft')
            ->assertHasErrors('article')
            ->assertDispatched('dis-toast');
        $this->assertSame(2, ArticleRevision::query()->where('article_id', $article->id)->count());
    }

    public function test_dis_can_delete_article_and_remove_all_article_content(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $article = $this->publishArticle($dis);
        $revision = $article->publishedRevision;
        $tag = KeywordTag::create(['name' => 'Deletion test', 'normalized_name' => 'deletion test']);
        $revision->keywordTags()->attach($tag);
        $reference = $revision->references()->create(['citation' => 'Deletion reference', 'position' => 0]);
        app(AttachmentManager::class)->store($revision, [UploadedFile::fake()->create('article.pdf', 20, 'application/pdf')], $dis);
        $attachment = $revision->attachments()->firstOrFail();
        $attachmentPath = $attachment->path;

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->call('deleteArticle')
            ->assertRedirect(route('articles.index'));

        $article->refresh();
        $this->assertSame('deleted', $article->status);
        $this->assertNull($article->published_revision_id);
        $this->assertNotNull($article->redacted_at);
        $this->assertDatabaseMissing('article_revisions', ['id' => $revision->id]);
        $this->assertDatabaseMissing('article_references', ['id' => $reference->id]);
        $this->assertDatabaseMissing('keyword_taggables', ['taggable_id' => $revision->id]);
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        $this->assertDatabaseHas('redactions', [
            'target_type' => Article::class,
            'target_id' => $article->id,
            'field' => 'article_deleted',
        ]);
        Storage::disk('local')->assertMissing($attachmentPath);

        app(ArticleDeletionManager::class)->delete($article->id, $dis);
        $this->assertSame(1, Redaction::query()
            ->where('target_type', Article::class)
            ->where('target_id', $article->id)
            ->where('field', 'article_deleted')
            ->count());

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware()->get(route('articles.show', ['article' => $article->id]))->assertForbidden();
        Livewire::test(ArticleIndex::class)
            ->assertDontSee('Published article')
            ->assertDontSee('Deletion test');
        $this->withoutMiddleware()->get(route('tags.show', ['tag' => $tag->id]))
            ->assertDontSee('Published article')
            ->assertDontSee('Deletion test');
        $this->get(route('attachments.show', ['attachment' => $attachment->id]))->assertForbidden();

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $this->withoutMiddleware()->get(route('articles.show', ['article' => $article->id]))->assertForbidden();
        Livewire::test(ArticleIndex::class)->assertDontSee('Published article');
    }

    public function test_legacy_withdrawn_articles_are_hidden_without_creating_a_deletion_record(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $article = $this->publishArticle($dis);
        $revision = $article->publishedRevision;
        app(AttachmentManager::class)->store($revision, [UploadedFile::fake()->create('withdrawn.pdf', 20, 'application/pdf')], $dis);
        $attachment = $revision->attachments()->firstOrFail();
        $article->update(['status' => 'withdrawn', 'published_revision_id' => null]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleIndex::class)->assertDontSee('Published article');
        $this->withoutMiddleware()->get(route('articles.show', ['article' => $article->id]))->assertForbidden();
        $this->get(route('attachments.show', ['attachment' => $attachment->id]))->assertForbidden();

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        Livewire::test(ArticleIndex::class)->assertDontSee('Published article');
        $this->withoutMiddleware()->get(route('articles.show', ['article' => $article->id]))->assertForbidden();
        $this->assertDatabaseMissing('redactions', [
            'target_type' => Article::class,
            'target_id' => $article->id,
            'field' => 'article_deleted',
        ]);
    }

    public function test_article_pages_require_login(): void
    {
        $this->get(route('articles.index'))->assertRedirect(route('login'));
        $this->get(route('articles.create'))->assertRedirect(route('login'));
    }

    public function test_members_can_search_published_article_text_without_draft_or_withdrawn_leaks(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $published = $this->publishArticle($dis);
        $draft = $this->createDraft($dis);

        ArticleRevision::query()->where('article_id', $draft->id)->update([
            'title' => 'Private clinical draft',
            'body_markdown' => 'Private clinical draft body',
        ]);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        Livewire::test(ArticleIndex::class)
            ->set('search', 'Published content')
            ->assertSee($published->publishedRevision->title)
            ->assertSee('Published content')
            ->set('search', 'Private clinical draft')
            ->assertDontSee('Private clinical draft');

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleShow::class, ['article' => $published->id])->call('deleteArticle')->assertRedirect(route('articles.index'));

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        Livewire::test(ArticleIndex::class)
            ->set('search', 'Published content')
            ->assertDontSee($published->publishedRevision->title);
    }

    private function createDraft(User $dis): Article
    {
        $article = Article::create(['author_id' => $dis->id, 'revision_version' => 1, 'status' => 'draft']);
        ArticleRevision::create(['article_id' => $article->id, 'author_id' => $dis->id, 'version' => 1, 'title' => 'Draft article', 'body_markdown' => 'Draft content']);

        return $article->fresh();
    }

    private function publishArticle(User $dis): Article
    {
        $article = $this->createDraft($dis);
        $revision = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'approved_by' => $dis->id,
            'version' => 2,
            'title' => 'Published article',
            'body_markdown' => '# Published content',
            'approved_at' => now(),
        ]);
        $article->update(['revision_version' => 2, 'status' => 'published', 'published_revision_id' => $revision->id]);

        return $article->fresh();
    }
}
