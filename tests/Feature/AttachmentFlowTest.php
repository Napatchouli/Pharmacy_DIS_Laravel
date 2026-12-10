<?php

namespace Tests\Feature;

use App\Livewire\Cases\Show as CaseShow;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\ConsultationCase;
use App\Models\User;
use App\Http\Middleware\EnsureAccountSession;
use App\Services\AttachmentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AttachmentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_removed_message_upload_is_not_saved_with_the_message(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $case = ConsultationCase::factory()->create(['requester_id' => $owner->id]);
        $pdf = "%PDF-1.4\n%%EOF\n";

        $component = Livewire::actingAs($owner)->test(CaseShow::class, ['case' => $case->id])
            ->set('message', 'ข้อความทดสอบไฟล์แนบ')
            ->set('messageFiles', [
                UploadedFile::fake()->createWithContent('remove.pdf', $pdf),
                UploadedFile::fake()->createWithContent('keep.pdf', $pdf),
            ])
            ->assertSee('remove.pdf')
            ->assertSee('keep.pdf');

        [$removed] = $component->get('messageFiles');
        $component->call('_removeUpload', 'messageFiles', $removed->getFilename())
            ->assertDontSee('remove.pdf')
            ->assertSee('keep.pdf')
            ->call('sendMessage')
            ->assertHasNoErrors()
            ->assertSet('messageFiles', []);

        $attachments = $case->messages()->sole()->attachments()->get();
        $this->assertSame(['keep.pdf'], $attachments->pluck('original_name')->all());
        Storage::disk('local')->assertExists($attachments->sole()->path);
    }

    public function test_case_files_are_limited_and_private_to_requester_and_dis(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $other = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $owner->id]);

        app(AttachmentManager::class)->store($case, [UploadedFile::fake()->create('case.pdf', 20, 'application/pdf')], $owner);
        $attachment = $case->attachments()->firstOrFail();

        foreach ([$owner, $dis] as $reader) {
            $this->actingAs($reader)->withSession(['account_session_version' => $reader->session_version]);
            $this->withoutMiddleware(EnsureAccountSession::class)
                ->get(route('attachments.show', ['attachment' => $attachment->id]))
                ->assertOk();
        }

        $this->actingAs($other)->withoutMiddleware(EnsureAccountSession::class)->get(route('attachments.show', ['attachment' => $attachment->id]))->assertForbidden();
        $this->actingAs($admin)->withoutMiddleware(EnsureAccountSession::class)->get(route('attachments.show', ['attachment' => $attachment->id]))->assertForbidden();
        $owner->update(['is_active' => false]);
        $this->actingAs($owner)->withoutMiddleware(EnsureAccountSession::class)->get(route('attachments.show', ['attachment' => $attachment->id]))->assertForbidden();
        $dis->update(['roles' => ['requester']]);
        $this->actingAs($dis)->withoutMiddleware(EnsureAccountSession::class)->get(route('attachments.show', ['attachment' => $attachment->id]))->assertForbidden();
        $this->assertStringNotContainsString('/storage/', route('attachments.show', ['attachment' => $attachment->id]));
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_file_type_size_and_count_are_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $case = ConsultationCase::factory()->create(['requester_id' => $user->id]);
        $manager = app(AttachmentManager::class);

        try {
            $manager->store($case, [UploadedFile::fake()->create('notes.txt', 1, 'text/plain')], $user);
            $this->fail('invalid MIME should be rejected');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('files', $exception->errors());
        }

        try {
            $manager->store($case, [UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf')], $user);
            $this->fail('oversized file should be rejected');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('files', $exception->errors());
        }

        try {
            $manager->store($case, array_fill(0, 6, UploadedFile::fake()->create('too-many.pdf', 1, 'application/pdf')), $user);
            $this->fail('six files should be rejected');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('files', $exception->errors());
        }

        $this->assertDatabaseCount('attachments', 0);
    }

    public function test_published_article_file_is_withdrawn_with_the_article(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $article = Article::create(['author_id' => $dis->id, 'revision_version' => 0, 'status' => 'published']);
        $revision = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'approved_by' => $dis->id,
            'version' => 1,
            'title' => 'เผยแพร่พร้อมไฟล์',
            'body_markdown' => 'เนื้อหา',
            'approved_at' => now(),
        ]);
        $article->update(['revision_version' => 1, 'published_revision_id' => $revision->id]);
        app(AttachmentManager::class)->store($revision, [UploadedFile::fake()->create('guide.png', 20, 'image/png')], $dis);
        $attachment = $revision->attachments()->firstOrFail();

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(EnsureAccountSession::class)
            ->get(route('attachments.show', ['attachment' => $attachment->id]))
            ->assertOk();

        $article->update(['status' => 'withdrawn', 'published_revision_id' => null]);
        $this->get(route('attachments.show', ['attachment' => $attachment->id]))->assertForbidden();
    }
}
