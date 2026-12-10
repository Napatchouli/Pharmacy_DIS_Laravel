<?php

namespace Tests\Feature;

use App\Livewire\Articles\Show as ArticleShow;
use App\Livewire\History\Index as HistoryIndex;
use App\Models\Article;
use App\Models\ArticleHistory;
use App\Models\ArticleRevision;
use App\Models\CaseAnswerHistory;
use App\Models\NewsHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleHistoryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_article_saves_and_publication_are_recorded_for_dis(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis'], 'username' => 'history-dis']);
        $article = $this->createDraft($dis, 'Initial title');
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Edited title')
            ->set('body', 'Edited body')
            ->call('saveDraft');
        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Published title')
            ->set('body', 'Published body')
            ->call('approve');

        $this->assertSame(
            ['published', 'edited'],
            ArticleHistory::query()->orderByDesc('id')->pluck('action')->all(),
        );
        $this->assertDatabaseHas('article_histories', [
            'article_id' => $article->id,
            'username' => 'history-dis',
            'action' => 'published',
            'title' => 'Published title',
        ]);

        Livewire::test(HistoryIndex::class)
            ->assertSee('Published title')
            ->assertSee('บันทึกการแก้ไขสำเร็จ')
            ->assertSee('เผยแพร่')
            ->assertSee('history-dis');
    }

    public function test_deletion_scrubs_previous_titles_and_keeps_a_deleted_history_row(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis'], 'username' => 'delete-dis']);
        $article = $this->createDraft($dis, 'Sensitive title');
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        Livewire::test(ArticleShow::class, ['article' => $article->id])
            ->set('title', 'Sensitive published title')
            ->set('body', 'Published body')
            ->call('approve')
            ->call('deleteArticle');

        $this->assertSame(2, ArticleHistory::query()->where('article_id', $article->id)->count());
        $this->assertSame(
            ['บทความที่ลบแล้ว', 'บทความที่ลบแล้ว'],
            ArticleHistory::query()->where('article_id', $article->id)->pluck('title')->all(),
        );
        $this->assertDatabaseHas('article_histories', [
            'article_id' => $article->id,
            'action' => 'deleted',
            'username' => 'delete-dis',
            'title' => 'บทความที่ลบแล้ว',
        ]);

        Livewire::test(HistoryIndex::class)
            ->assertSee('บทความที่ลบแล้ว')
            ->assertDontSee('Sensitive published title')
            ->assertDontSee('Sensitive title');
    }

    public function test_history_is_server_denied_to_non_dis_users(): void
    {
        $member = User::factory()->create(['roles' => ['requester']]);
        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);

        $this->withoutMiddleware()->get(route('history.index'))->assertForbidden();
    }

    public function test_history_tables_are_limited_to_ten_rows_and_use_direct_page_items(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis'], 'username' => 'history-pagination-dis']);

        foreach (range(1, 11) as $row) {
            ArticleHistory::create([
                'article_id' => 1000 + $row,
                'actor_id' => $dis->id,
                'username' => $dis->username,
                'action' => 'edited',
                'title' => 'Article history '.$row,
                'occurred_at' => now()->subMinutes($row),
            ]);
            CaseAnswerHistory::create([
                'consultation_case_id' => 2000 + $row,
                'answer_revision_id' => 3000 + $row,
                'actor_id' => $dis->id,
                'username' => $dis->username,
                'action' => 'approved',
                'subject' => 'Case history '.$row,
                'occurred_at' => now()->subMinutes($row),
            ]);
            NewsHistory::create([
                'news_id' => 4000 + $row,
                'actor_id' => $dis->id,
                'username' => $dis->username,
                'action' => 'published',
                'title' => 'News history '.$row,
                'occurred_at' => now()->subMinutes($row),
            ]);
        }

        $component = Livewire::actingAs($dis)->test(HistoryIndex::class)
            ->assertSee('<th scope="row">Article history 1</th>', false)
            ->assertDontSee('<th scope="row">Article history 11</th>', false)
            ->assertSee('<th scope="row">Case history 1</th>', false)
            ->assertDontSee('<th scope="row">Case history 11</th>', false)
            ->assertSee('<th scope="row">News history 1</th>', false)
            ->assertDontSee('<th scope="row">News history 11</th>', false)
            ->assertSee('class="page-item active"', false)
            ->assertSee('wire:click="gotoPage(2, \'articlesPage\')"', false);

        $component->call('gotoPage', 2, 'articlesPage')
            ->assertSee('<th scope="row">Article history 11</th>', false)
            ->assertDontSee('<th scope="row">Article history 1</th>', false)
            ->assertSee('<th scope="row">Case history 1</th>', false)
            ->assertSee('<th scope="row">News history 1</th>', false);
    }

    private function createDraft(User $dis, string $title): Article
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
            'body_markdown' => 'Draft body',
        ]);

        return $article->fresh();
    }
}
