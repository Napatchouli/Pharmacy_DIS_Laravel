<?php

namespace Tests\Feature;

use App\Livewire\History\Index as HistoryIndex;
use App\Livewire\News\Create as NewsCreate;
use App\Livewire\News\Index as NewsIndex;
use App\Livewire\News\Show as NewsShow;
use App\Models\News;
use App\Models\NewsHistory;
use App\Models\NewsRevision;
use App\Models\User;
use App\Services\AttachmentManager;
use App\Services\NewsDeletionManager;
use App\Services\NewsHistoryRecorder;
use App\Http\Middleware\EnsureAccountSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class NewsFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dis_can_publish_a_news_item_directly_with_its_first_revision(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);

        $form = Livewire::actingAs($dis)->test(NewsCreate::class)
            ->set('title', 'ประกาศจากหน้าสร้าง')
            ->set('body', '**รายละเอียดสำคัญ**');
        $form->call('publish')->assertHasErrors('cover');
        $this->assertDatabaseCount('news', 0);

        $form->set('cover', $this->fakePng(1200, 675))
            ->call('publish')->assertHasNoErrors()->assertRedirect();

        $news = News::query()->firstOrFail();
        $revision = $news->publishedRevision;
        $this->assertSame('published', $news->status);
        $this->assertTrue($news->first_published_at->equalTo($revision->approved_at));
        $this->assertSame($dis->id, $revision->approved_by);
        $this->assertNotNull($revision->cover_attachment_id);
        $this->assertDatabaseCount('news_revisions', 1);
        $this->assertDatabaseHas('news_histories', ['news_id' => $news->id, 'action' => 'published']);

        $member = User::factory()->create();
        $this->actingAs($member)->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('news.show', $news))
            ->assertOk()->assertSee('<strong>รายละเอียดสำคัญ</strong>', false);
    }

    public function test_dis_can_create_a_private_draft_with_cover_and_files(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis'], 'username' => 'news-draft-dis']);
        $member = User::factory()->create();
        $cover = $this->fakePng(1200, 675);
        $pdf = UploadedFile::fake()->createWithContent('policy.pdf', "%PDF-1.4\n%%EOF\n");

        Livewire::actingAs($dis)->test(NewsCreate::class)
            ->set('title', 'ข่าวร่างภายใน')
            ->set('body', 'เนื้อหาข่าวร่างที่เป็นความลับ')
            ->set('cover', $cover)
            ->set('files', [$pdf])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $news = News::query()->firstOrFail();
        $revision = $news->latestRevision;
        $this->assertSame('draft', $news->status);
        $this->assertNotNull($revision?->cover_attachment_id);
        $this->assertSame(2, $revision?->attachments()->count());
        $this->assertDatabaseHas('news_histories', [
            'news_id' => $news->id,
            'username' => 'news-draft-dis',
            'action' => 'drafted',
            'title' => 'ข่าวร่างภายใน',
        ]);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware()->get(route('news.show', ['news' => $news->id]))->assertForbidden();
        Livewire::test(NewsIndex::class)->assertDontSee('ข่าวร่างภายใน');
    }

    public function test_dis_can_publish_the_draft_and_members_and_admin_can_read_it(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $news = $this->createDraft($dis, 'ประกาศเผยแพร่', 'เนื้อหาที่เผยแพร่แล้ว');

        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])
            ->call('publish')
            ->assertHasNoErrors()
            ->assertDispatched('dis-toast');

        $news->refresh();
        $revision = $news->publishedRevision;
        $this->assertSame('published', $news->status);
        $this->assertNotNull($news->first_published_at);
        $this->assertSame($news->id, $revision?->news_id);
        $this->assertDatabaseHas('news_histories', ['news_id' => $news->id, 'action' => 'published']);

        foreach ([$member, $admin] as $reader) {
            $this->actingAs($reader)->withSession(['account_session_version' => $reader->session_version]);
            Livewire::test(NewsIndex::class)->assertSee('ประกาศเผยแพร่');
            $this->withoutMiddleware()->get(route('news.show', ['news' => $news->id]))
                ->assertOk()
                ->assertSee('เนื้อหาที่เผยแพร่แล้ว');
        }
    }

    public function test_any_active_dis_can_publish_a_team_draft(): void
    {
        Storage::fake('local');
        $author = User::factory()->create(['roles' => ['requester', 'dis']]);
        $teammate = User::factory()->create(['roles' => ['requester', 'dis']]);
        $news = $this->createDraft($author, 'ร่างของทีม', 'เนื้อหาของทีม');

        Livewire::actingAs($teammate)->test(NewsShow::class, ['news' => $news->id])
            ->call('publish')
            ->assertHasNoErrors();

        $this->assertSame('published', $news->fresh()->status);
        $this->assertDatabaseHas('news_histories', [
            'news_id' => $news->id,
            'username' => $teammate->username,
            'action' => 'published',
        ]);
    }

    public function test_published_news_keeps_the_public_revision_while_dis_saves_a_new_draft(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $news = $this->createDraft($dis, 'Published title', 'Published body');
        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])->call('publish');

        $published = $news->fresh(['publishedRevision.coverAttachment', 'publishedRevision.fileAttachments']);
        $oldCover = $published->publishedRevision->coverAttachment;
        $oldFile = $published->publishedRevision->fileAttachments->firstOrFail();

        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])
            ->set('title', 'Unpublished update')
            ->set('body', 'Unpublished body')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $edited = $news->fresh(['publishedRevision', 'latestRevision.coverAttachment', 'latestRevision.fileAttachments']);
        $this->assertSame('published', $edited->status);
        $this->assertSame('Published title', $edited->publishedRevision->title);
        $this->assertSame('Unpublished update', $edited->latestRevision->title);
        $this->assertNotSame($edited->published_revision_id, $edited->latestRevision->id);
        $this->assertNotSame($oldCover->id, $edited->latestRevision->coverAttachment->id);
        $this->assertDatabaseHas('news_histories', ['news_id' => $news->id, 'action' => 'edited', 'title' => 'Unpublished update']);

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)->get(route('news.show', ['news' => $news->id]))
            ->assertOk()
            ->assertSee('Published title')
            ->assertDontSee('Unpublished update');
        $this->withoutMiddleware(EnsureAccountSession::class)->get(route('attachments.show', ['attachment' => $oldCover->id]))->assertOk();
        $this->get(route('attachments.show', ['attachment' => $oldFile->id]))->assertOk();
        $this->get(route('attachments.show', ['attachment' => $edited->latestRevision->coverAttachment->id]))->assertForbidden();
        $this->get(route('attachments.show', ['attachment' => $edited->latestRevision->fileAttachments->firstOrFail()->id]))->assertForbidden();
    }

    public function test_dis_can_publish_a_new_revision_without_changing_first_publish_date(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $news = $this->createDraft($dis, 'Initial title', 'Initial body');
        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])->call('publish');
        $firstPublishedAt = $news->fresh()->first_published_at;
        $oldRevision = $news->fresh()->publishedRevision;
        $oldCover = $oldRevision->coverAttachment;

        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])
            ->set('title', 'Edited draft')
            ->set('body', 'Edited draft body')
            ->call('saveDraft')
            ->set('title', 'Published update')
            ->set('body', 'Published update body')
            ->call('publish')
            ->assertHasNoErrors();

        $updated = $news->fresh(['publishedRevision.coverAttachment']);
        $this->assertTrue($firstPublishedAt->equalTo($updated->first_published_at));
        $this->assertSame('Published update', $updated->publishedRevision->title);
        $this->assertNotSame($oldRevision->id, $updated->published_revision_id);
        $this->assertNotNull($updated->publishedRevision->approved_at);
        $this->assertSame(
            ['drafted', 'published', 'edited', 'published'],
            NewsHistory::query()->where('news_id', $news->id)->orderByDesc('id')->pluck('action')->reverse()->values()->all(),
        );

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)->get(route('news.show', ['news' => $news->id]))
            ->assertOk()
            ->assertSee('Published update')
            ->assertDontSee('Initial title');
        $this->get(route('attachments.show', ['attachment' => $oldCover->id]))->assertForbidden();
        $this->get(route('attachments.show', ['attachment' => $updated->publishedRevision->coverAttachment->id]))->assertOk();
    }

    public function test_stale_news_revision_cannot_overwrite_newer_work(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $news = $this->createDraft($dis, 'Initial title', 'Initial body');
        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])->call('publish');

        $stale = Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id]);
        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])
            ->set('title', 'Newer update')
            ->set('body', 'Newer body')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $stale->set('title', 'Stale update')->set('body', 'Stale body')
            ->call('saveDraft')
            ->assertHasErrors('news');
        $this->assertSame(2, NewsRevision::query()->where('news_id', $news->id)->count());
    }

    public function test_revoked_dis_cannot_edit_or_open_a_pending_revision_but_team_can_publish_it(): void
    {
        Storage::fake('local');
        $author = User::factory()->create(['roles' => ['requester', 'dis']]);
        $editor = User::factory()->create(['roles' => ['requester', 'dis']]);
        $news = $this->createDraft($author, 'Initial title', 'Initial body');
        Livewire::actingAs($author)->test(NewsShow::class, ['news' => $news->id])->call('publish');

        Livewire::actingAs($editor)->test(NewsShow::class, ['news' => $news->id])
            ->set('title', 'Team draft')
            ->set('body', 'Team draft body')
            ->call('saveDraft')
            ->assertHasNoErrors();
        $pending = $news->fresh(['latestRevision.coverAttachment']);
        $pendingCover = $pending->latestRevision->coverAttachment;
        $editor->update(['roles' => ['requester']]);

        $this->actingAs($editor)->withSession(['account_session_version' => $editor->session_version]);
        Livewire::test(NewsShow::class, ['news' => $news->id])
            ->call('saveDraft')
            ->assertForbidden();
        $this->withoutMiddleware(EnsureAccountSession::class)->get(route('attachments.show', ['attachment' => $pendingCover->id]))->assertForbidden();

        Livewire::actingAs($author)->test(NewsShow::class, ['news' => $news->id])
            ->call('publish')
            ->assertHasNoErrors();
        $this->assertSame('published', $news->fresh()->status);
    }

    public function test_news_files_are_private_until_publish_and_follow_news_permissions(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $other = User::factory()->create();
        $news = $this->createDraft($dis, 'ไฟล์ข่าว', 'เนื้อหาไฟล์ข่าว');
        $attachment = $news->latestRevision->fileAttachments()->firstOrFail();
        $cover = $news->latestRevision->coverAttachment;

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class);
        $this->get(route('attachments.show', ['attachment' => $attachment->id]))->assertForbidden();
        $this->get(route('attachments.show', ['attachment' => $cover->id]))->assertForbidden();

        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])->call('publish');

        foreach ([$attachment, $cover] as $publishedAttachment) {
            $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
            $this->get(route('attachments.show', ['attachment' => $publishedAttachment->id]))->assertOk();
            $this->actingAs($other)->withSession(['account_session_version' => $other->session_version]);
            $this->get(route('attachments.show', ['attachment' => $publishedAttachment->id]))->assertOk();
        }
    }

    public function test_news_history_is_dis_only_and_does_not_expose_body_or_file_path(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis'], 'username' => 'news-history-dis']);
        $member = User::factory()->create();
        $news = $this->createDraft($dis, 'ประวัติข่าว', 'ไม่ควรอยู่ในประวัติ');
        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])->call('saveDraft')->call('publish');

        Livewire::actingAs($dis)->test(HistoryIndex::class)
            ->assertSee('ประวัติข่าว')
            ->assertSee('สร้างฉบับร่าง')
            ->assertSee('บันทึกการแก้ไขร่าง')
            ->assertSee('เผยแพร่')
            ->assertSee('news-history-dis')
            ->assertDontSee('ไม่ควรอยู่ในประวัติ')
            ->assertDontSee('attachments/');

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware()->get(route('history.index'))->assertForbidden();
    }

    public function test_cover_dimensions_and_size_are_validated_on_the_server(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);

        Livewire::actingAs($dis)->test(NewsCreate::class)
            ->set('title', 'ข่าวภาพผิดขนาด')
            ->set('body', 'เนื้อหา')
            ->set('cover', $this->fakePng(1000, 600))
            ->call('submit')
            ->assertHasErrors('cover');

        Livewire::actingAs($dis)->test(NewsCreate::class)
            ->set('title', 'ข่าวภาพใหญ่')
            ->set('body', 'เนื้อหา')
            ->set('cover', $this->fakePng(1200, 675, 2_100_000))
            ->call('submit')
            ->assertHasErrors('cover');

        $this->assertDatabaseCount('news', 0);
    }

    public function test_revoked_dis_cannot_create_or_read_history_but_can_read_published_news(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $news = $this->createDraft($dis, 'ข่าวสิทธิ์', 'ข่าวที่เผยแพร่แล้ว');
        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])->call('publish');
        $dis->update(['roles' => ['requester']]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $this->withoutMiddleware()->get(route('news.create'))->assertForbidden();
        $this->withoutMiddleware()->get(route('history.index'))->assertForbidden();
        $this->withoutMiddleware()->get(route('news.show', ['news' => $news->id]))->assertOk()->assertSee('ข่าวที่เผยแพร่แล้ว');
    }

    public function test_dis_deleting_news_removes_every_revision_and_file_but_keeps_a_title_history_tombstone(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis'], 'username' => 'news-delete-dis']);
        $member = User::factory()->create();
        $news = $this->createDraft($dis, 'ประกาศฉบับแรก', 'เนื้อหาฉบับแรก');

        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])
            ->call('publish')
            ->set('title', 'ประกาศฉบับแก้ไข')
            ->set('body', 'เนื้อหาฉบับแก้ไข')
            ->call('saveDraft')
            ->assertHasNoErrors();

        $news = $news->fresh(['latestRevision.attachments', 'publishedRevision.attachments']);
        $attachmentIds = $news->revisions()->with('attachments')->get()->flatMap(fn (NewsRevision $revision) => $revision->attachments->pluck('id'))->all();
        $paths = $news->revisions()->with('attachments')->get()->flatMap(fn (NewsRevision $revision) => $revision->attachments->pluck('path')->unique())->values()->all();
        $this->assertGreaterThan(1, $news->revisions()->count());
        $this->assertNotEmpty($attachmentIds);

        Livewire::actingAs($dis)->test(NewsShow::class, ['news' => $news->id])
            ->call('deleteNews')
            ->assertRedirect(route('news.index'));

        $this->assertSame('deleted', $news->fresh()->status);
        $this->assertDatabaseCount('news_revisions', 0);
        $this->assertDatabaseCount('attachments', 0);
        $this->assertDatabaseHas('redactions', [
            'target_type' => News::class,
            'target_id' => $news->id,
            'field' => 'news_deleted',
        ]);
        $this->assertDatabaseHas('news_histories', [
            'news_id' => $news->id,
            'username' => 'news-delete-dis',
            'action' => 'deleted',
            'title' => 'ประกาศฉบับแก้ไข',
        ]);
        $this->assertDatabaseCount('news_deletion_files', count(array_unique(array_map(fn (string $path): string => 'local|'.$path, $paths))));
        foreach ($paths as $path) {
            Storage::disk('local')->assertMissing($path);
        }
        foreach ($attachmentIds as $attachmentId) {
            $this->withoutMiddleware(EnsureAccountSession::class)
                ->actingAs($member)
                ->get(route('attachments.show', ['attachment' => $attachmentId]))
                ->assertNotFound();
        }

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        Livewire::test(NewsIndex::class)->assertDontSee('ประกาศฉบับแก้ไข');
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('news.show', ['news' => $news->id]))
            ->assertForbidden();

        // A retry is idempotent and can clean evidence that remains pending.
        app(NewsDeletionManager::class)->delete($news->id, $dis);
        $this->assertSame('deleted', $news->fresh()->status);
    }

    private function createDraft(User $dis, string $title, string $body): News
    {
        $news = News::query()->create([
            'author_id' => $dis->id,
            'revision_version' => 1,
            'status' => 'draft',
        ]);
        $revision = NewsRevision::query()->create([
            'news_id' => $news->id,
            'author_id' => $dis->id,
            'version' => 1,
            'title' => $title,
            'body_markdown' => $body,
        ]);
        app(AttachmentManager::class)->store($revision, [$this->fakePng(1200, 675)], $dis, 'cover');
        $revision->update(['cover_attachment_id' => $revision->attachments()->where('purpose', 'cover')->latest('id')->value('id')]);
        app(AttachmentManager::class)->store($revision, [UploadedFile::fake()->create('news.pdf', 20, 'application/pdf')], $dis);
        app(NewsHistoryRecorder::class)->record($news, $dis, 'drafted', $title);

        return $news->fresh(['latestRevision.coverAttachment', 'latestRevision.fileAttachments']);
    }

    private function fakePng(int $width, int $height, int $padding = 0): UploadedFile
    {
        $row = "\x00".str_repeat("\x00", $width * 3);
        $pixels = gzcompress(str_repeat($row, $height));
        $png = "\x89PNG\r\n\x1a\n"
            .$this->pngChunk('IHDR', pack('N2C5', $width, $height, 8, 2, 0, 0, 0))
            .$this->pngChunk('IDAT', $pixels)
            .$this->pngChunk('IEND', '');

        return UploadedFile::fake()->createWithContent('cover.png', $png.str_repeat('x', $padding));
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', hexdec(hash('crc32b', $type.$data)));
    }
}
