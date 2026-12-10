<?php

namespace Tests\Feature;

use App\Livewire\Articles\Create;
use App\Models\Article;
use App\Models\News;
use App\Models\NewsRevision;
use App\Models\User;
use App\Http\Middleware\EnsureAccountSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_article_publication_appears_in_the_published_only_home_carousel(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();

        Livewire::actingAs($dis)->test(Create::class)
            ->set('title', 'บทความร่างที่ไม่แสดง')
            ->set('body', 'เนื้อหาฉบับร่าง')
            ->call('submit')->assertHasNoErrors();
        Livewire::actingAs($dis)->test(Create::class)
            ->set('title', 'บทความพร้อมเผยแพร่')
            ->set('body', 'เนื้อหาฉบับเผยแพร่')
            ->call('publish')->assertHasNoErrors()->assertRedirect();

        $published = Article::query()->where('status', 'published')->firstOrFail();
        $this->assertSame(1, $published->revisions()->count());
        $this->assertSame($dis->id, $published->publishedRevision->approved_by);
        $this->assertDatabaseHas('article_histories', ['article_id' => $published->id, 'action' => 'published']);
        $published->revisions()->create([
            'author_id' => $dis->id,
            'version' => 2,
            'title' => 'ฉบับแก้ไขที่ยังไม่เผยแพร่',
            'body_markdown' => 'เนื้อหาที่ห้ามแสดง',
        ]);

        $this->actingAs($member)->withoutMiddleware(EnsureAccountSession::class)->get(route('home'))
            ->assertOk()
            ->assertSee('บทความพร้อมเผยแพร่')
            ->assertSee(route('articles.show', $published))
            ->assertDontSee('บทความร่างที่ไม่แสดง')
            ->assertDontSee('ฉบับแก้ไขที่ยังไม่เผยแพร่');
    }

    public function test_dashboard_shows_only_current_bangkok_month_news_in_latest_first_order(): void
    {
        $user = User::factory()->create();
        $monthStart = Carbon::now('Asia/Bangkok')->startOfMonth();
        $latest = $this->createPublishedNews('ข่าวล่าสุด', $monthStart->copy()->addDays(2));
        $older = $this->createPublishedNews('ข่าวก่อนหน้า', $monthStart->copy()->addDay());
        $previousMonth = $this->createPublishedNews('ข่าวเดือนก่อน', $monthStart->copy()->subDay());
        $nextMonth = $this->createPublishedNews('ข่าวเดือนหน้า', $monthStart->copy()->addMonth());
        $draft = $this->createPublishedNews('ข่าวร่าง', $monthStart->copy()->addDays(3), 'draft');

        $this->withSession(['account_session_version' => $user->session_version])->actingAs($user);
        $response = $this->withoutMiddleware(EnsureAccountSession::class)->get(route('home'));

        $response->assertOk()
            ->assertSee('ข่าวประกาศเดือนนี้')
            ->assertSee('ข่าวล่าสุด')
            ->assertSee('ข่าวก่อนหน้า')
            ->assertDontSee('ข่าวเดือนก่อน')
            ->assertDontSee('ข่าวเดือนหน้า')
            ->assertDontSee('ข่าวร่าง')
            ->assertSee(route('news.show', ['news' => $latest->id]));
        $this->assertLessThan(
            $response->getContent() !== false ? strpos($response->getContent(), 'ข่าวก่อนหน้า') : PHP_INT_MAX,
            $response->getContent() !== false ? strpos($response->getContent(), 'ข่าวล่าสุด') : PHP_INT_MAX,
        );
        $this->assertNotSame($latest->id, $older->id);
        $this->assertNotSame($previousMonth->id, $nextMonth->id);
        $this->assertNotSame($draft->id, $latest->id);
    }

    public function test_dashboard_shows_empty_month_message_and_news_link_when_no_current_news_exists(): void
    {
        $user = User::factory()->create();
        $monthStart = Carbon::now('Asia/Bangkok')->startOfMonth();
        $this->createPublishedNews('ข่าวเดือนก่อน', $monthStart->copy()->subDay());

        $this->withSession(['account_session_version' => $user->session_version])->actingAs($user);
        $this->withoutMiddleware(EnsureAccountSession::class)->get(route('home'))
            ->assertOk()
            ->assertSee('ยังไม่มีข่าวประกาศเดือนนี้')
            ->assertSee(route('news.index'))
            ->assertDontSee('dis-dashboard-news__viewport', false);
    }

    public function test_dashboard_carousel_exposes_dots_without_arrow_buttons_for_more_than_three_news_items(): void
    {
        $user = User::factory()->create();
        $monthStart = Carbon::now('Asia/Bangkok')->startOfMonth();
        foreach (range(1, 4) as $index) {
            $this->createPublishedNews('ข่าวชุดที่ '.$index, $monthStart->copy()->addDays($index));
        }

        $this->withSession(['account_session_version' => $user->session_version])->actingAs($user);
        $this->withoutMiddleware(EnsureAccountSession::class)->get(route('home'))
            ->assertOk()
            ->assertSee('data-dis-news-dots', false)
            ->assertDontSee('<button class="dis-icon-button" type="button" data-dis-news-prev', false)
            ->assertDontSee('<button class="dis-icon-button" type="button" data-dis-news-next', false)
            ->assertSee('aria-roledescription="สไลด์"', false);
    }

    private function createPublishedNews(string $title, Carbon $firstPublishedAt, string $status = 'published'): News
    {
        $author = User::factory()->create(['roles' => ['requester', 'dis']]);
        $news = News::query()->create([
            'author_id' => $author->id,
            'revision_version' => 1,
            'status' => $status,
            'first_published_at' => $status === 'published' ? $firstPublishedAt : null,
        ]);
        $revision = NewsRevision::query()->create([
            'news_id' => $news->id,
            'author_id' => $author->id,
            'approved_by' => $status === 'published' ? $author->id : null,
            'version' => 1,
            'title' => $title,
            'body_markdown' => 'เนื้อหา '.$title,
            'approved_at' => $status === 'published' ? $firstPublishedAt : null,
        ]);
        if ($status === 'published') {
            $news->forceFill(['published_revision_id' => $revision->id])->save();
        }

        return $news->fresh();
    }
}
