<?php

namespace Tests\Feature;

use App\Livewire\Articles\Create as ArticleCreate;
use App\Livewire\Articles\Show as ArticleShow;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleQuestionTypeFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_create_persists_multiple_question_types_on_the_published_revision(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(ArticleCreate::class)
            ->set('title', 'Article with question types')
            ->set('body', 'Body')
            ->set('selectedQuestionTypes', ['interaction', 'other'])
            ->set('otherQuestionTypeDetail', 'โรงพยาบาลกำหนดเอง')
            ->call('publish')
            ->assertRedirect();

        $revision = ArticleRevision::query()->latest('id')->firstOrFail();
        $this->assertSame(['interaction', 'other'], $revision->questionTypeSelections()->orderBy('id')->pluck('type')->all());
        $this->assertDatabaseHas('article_question_types', [
            'article_revision_id' => $revision->id,
            'type' => 'other',
            'other_detail' => 'โรงพยาบาลกำหนดเอง',
        ]);
    }

    public function test_new_draft_question_types_do_not_change_the_published_revision_until_approval(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $article = Article::create(['author_id' => $dis->id, 'revision_version' => 1, 'status' => 'published']);
        $published = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'approved_by' => $dis->id,
            'version' => 1,
            'title' => 'Published',
            'body_markdown' => 'Published body',
            'approved_at' => now(),
        ]);
        $published->questionTypeSelections()->create(['type' => 'interaction']);
        $article->update(['published_revision_id' => $published->id]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Draft')
            ->set('body', 'Draft body')
            ->set('selectedQuestionTypes', ['availability'])
            ->call('saveDraft')
            ->assertHasNoErrors();

        $article->refresh();
        $this->assertSame(['interaction'], $article->publishedRevision->questionTypeSelections()->pluck('type')->all());
        $this->assertSame(['availability'], $article->latestRevision->questionTypeSelections()->pluck('type')->all());
    }

    public function test_other_question_type_requires_detail(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(ArticleCreate::class)
            ->set('title', 'Invalid article')
            ->set('body', 'Body')
            ->set('selectedQuestionTypes', ['other'])
            ->call('publish')
            ->assertHasErrors('otherQuestionTypeDetail');

        $this->assertDatabaseCount('articles', 0);
    }
}
