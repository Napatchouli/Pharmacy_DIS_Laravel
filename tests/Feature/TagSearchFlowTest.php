<?php

namespace Tests\Feature;

use App\Livewire\Tags\Show as TagShow;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ConsultationCase;
use App\Models\User;
use App\Services\KeywordTagManager;
use App\Services\RedactionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TagSearchFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_sees_only_published_articles_and_no_case_group(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $tag = app(KeywordTagManager::class)->firstOrCreate('shared-search');
        $published = $this->publishArticle($dis, 'Published tagged result');
        $published->publishedRevision->keywordTags()->attach($tag);
        $draft = $this->createDraftArticle($dis, 'Private draft result');
        $draft->latestRevision->keywordTags()->attach($tag);
        $case = ConsultationCase::factory()->create(['subject' => 'Private tagged case result']);
        $case->keywordTags()->attach($tag);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        Livewire::test(TagShow::class, ['tag' => $tag->id])
            ->assertSee('Published tagged result')
            ->assertSee('บทความ')
            ->assertDontSee('Private draft result')
            ->assertDontSee('Private tagged case result')
            ->assertDontSee('เคส');

        $caseOnlyTag = app(KeywordTagManager::class)->firstOrCreate('case-only-private');
        $case->keywordTags()->attach($caseOnlyTag);
        Livewire::test(TagShow::class, ['tag' => $caseOnlyTag->id])
            ->assertSee('ไม่พบผลลัพธ์ที่เข้าถึงได้')
            ->assertDontSee('case-only-private')
            ->assertDontSee('Private tagged case result');
    }

    public function test_active_dis_sees_articles_and_cases_in_separate_scoped_groups(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $tag = app(KeywordTagManager::class)->firstOrCreate('dis-cross-category');
        $published = $this->publishArticle($dis, 'Published DIS result');
        $published->publishedRevision->keywordTags()->attach($tag);
        $draft = $this->createDraftArticle($dis, 'Draft DIS result');
        $draft->latestRevision->keywordTags()->attach($tag);
        $case = ConsultationCase::factory()->create(['subject' => 'DIS tagged case result']);
        $case->keywordTags()->attach($tag);

        $redactedCase = ConsultationCase::factory()->create(['subject' => 'Redacted tagged case result']);
        $redactedCase->keywordTags()->attach($tag);
        app(RedactionManager::class)->redactCase($redactedCase->id, $dis);

        $withdrawn = $this->publishArticle($dis, 'Withdrawn tagged result');
        $withdrawn->publishedRevision->keywordTags()->attach($tag);
        $withdrawn->update(['status' => 'withdrawn', 'published_revision_id' => null]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(TagShow::class, ['tag' => $tag->id])
            ->assertSee('Published DIS result')
            ->assertSee('Draft DIS result')
            ->assertSee('DIS tagged case result')
            ->assertSee('บทความ')
            ->assertSee('เคส')
            ->assertDontSee('Redacted tagged case result')
            ->assertDontSee('Withdrawn tagged result');
    }

    public function test_case_only_tag_names_and_suggestions_are_hidden_from_non_dis_users(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $tag = app(KeywordTagManager::class)->firstOrCreate('case-secret-suggestion');
        $case = ConsultationCase::factory()->create(['subject' => 'Secret case subject']);
        $case->keywordTags()->attach($tag);

        foreach ([$member, $admin] as $user) {
            $this->actingAs($user)->withSession(['account_session_version' => $user->session_version]);
            Livewire::test(TagShow::class, ['tag' => $tag->id])
                ->assertDontSee('case-secret-suggestion')
                ->assertDontSee('Secret case subject');
            $this->assertCount(0, app(KeywordTagManager::class)->suggestions('case-secret'));
        }

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $this->assertSame(['case-secret-suggestion'], app(KeywordTagManager::class)->suggestions('case-secret')->pluck('name')->all());
    }

    public function test_member_tag_results_follow_published_revision_until_approval(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $article = $this->publishArticle($dis, 'Revision scoped result');
        $publishedTag = app(KeywordTagManager::class)->firstOrCreate('published-revision-tag');
        $draftTag = app(KeywordTagManager::class)->firstOrCreate('draft-revision-tag');
        $article->publishedRevision->keywordTags()->attach($publishedTag);

        $draftRevision = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'version' => 3,
            'title' => 'Unapproved revision result',
            'body_markdown' => 'Unapproved body',
        ]);
        $draftRevision->keywordTags()->attach($draftTag);
        $article->update(['revision_version' => 3]);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        Livewire::test(TagShow::class, ['tag' => $publishedTag->id])->assertSee('Revision scoped result');
        Livewire::test(TagShow::class, ['tag' => $draftTag->id])
            ->assertSee('ไม่พบผลลัพธ์ที่เข้าถึงได้')
            ->assertDontSee('draft-revision-tag');

        $draftRevision->update(['approved_by' => $dis->id, 'approved_at' => now()]);
        $article->update(['status' => 'published', 'published_revision_id' => $draftRevision->id]);
        Livewire::test(TagShow::class, ['tag' => $draftTag->id])->assertSee('Unapproved revision result');
    }

    public function test_redaction_and_dis_role_revocation_change_results_on_the_next_request(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $tag = app(KeywordTagManager::class)->firstOrCreate('mutable-scope-tag');
        $article = $this->publishArticle($dis, 'Mutable article result');
        $article->publishedRevision->keywordTags()->attach($tag);
        $case = ConsultationCase::factory()->create(['subject' => 'Mutable case result']);
        $case->keywordTags()->attach($tag);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(TagShow::class, ['tag' => $tag->id])
            ->assertSee('Mutable article result')
            ->assertSee('Mutable case result');

        app(RedactionManager::class)->redactCase($case->id, $dis);
        $article->update(['status' => 'withdrawn', 'published_revision_id' => null]);
        $dis->update(['roles' => ['requester']]);

        $this->actingAs($dis->fresh())->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(TagShow::class, ['tag' => $tag->id])
            ->assertSee('ไม่พบผลลัพธ์ที่เข้าถึงได้')
            ->assertDontSee('Mutable article result')
            ->assertDontSee('Mutable case result')
            ->assertDontSee('เคส');
    }

    private function createDraftArticle(User $dis, string $title): Article
    {
        $article = Article::create([
            'author_id' => $dis->id,
            'revision_version' => 1,
            'status' => 'draft',
        ]);
        ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'version' => 1,
            'title' => $title,
            'body_markdown' => $title.' body',
        ]);

        return $article->fresh();
    }

    private function publishArticle(User $dis, string $title): Article
    {
        $article = $this->createDraftArticle($dis, $title.' draft');
        $revision = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'approved_by' => $dis->id,
            'version' => 2,
            'title' => $title,
            'body_markdown' => $title.' body',
            'approved_at' => now(),
        ]);
        $article->update([
            'revision_version' => 2,
            'status' => 'published',
            'published_revision_id' => $revision->id,
        ]);

        return $article->fresh(['publishedRevision', 'latestRevision']);
    }
}
