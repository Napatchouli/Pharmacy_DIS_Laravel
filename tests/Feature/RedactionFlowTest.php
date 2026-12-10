<?php

namespace Tests\Feature;

use App\Livewire\Articles\Show as ArticleShow;
use App\Livewire\Cases\Index as CaseIndex;
use App\Livewire\Cases\Show as CaseShow;
use App\Livewire\Notifications\Index as NotificationIndex;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Attachment;
use App\Models\CaseAnswerRevision;
use App\Models\CaseMessage;
use App\Models\CaseNotification;
use App\Models\ConsultationCase;
use App\Models\Redaction;
use App\Models\User;
use App\Services\AttachmentManager;
use App\Services\RedactionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RedactionFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dis_can_redact_case_history_files_search_and_old_notifications(): void
    {
        Storage::fake('local');
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'subject' => 'Sensitive case subject',
            'question' => 'Sensitive patient detail in question',
            'context' => 'Sensitive patient detail in context',
        ]);
        $message = CaseMessage::create([
            'consultation_case_id' => $case->id,
            'sender_id' => $requester->id,
            'body' => 'Sensitive private message body',
        ]);
        $answer = CaseAnswerRevision::create([
            'consultation_case_id' => $case->id,
            'author_id' => $dis->id,
            'version' => 1,
            'body_markdown' => 'Sensitive answer history body',
            'approved_at' => now(),
        ]);

        app(AttachmentManager::class)->store($case, [UploadedFile::fake()->create('case.pdf', 20, 'application/pdf')], $requester);
        app(AttachmentManager::class)->store($message, [UploadedFile::fake()->create('message.pdf', 20, 'application/pdf')], $requester);
        app(AttachmentManager::class)->store($answer, [UploadedFile::fake()->create('answer.pdf', 20, 'application/pdf')], $dis);
        $attachment = Attachment::query()->where('attachable_type', $case::class)->firstOrFail();
        CaseNotification::create(['recipient_id' => $dis->id, 'consultation_case_id' => $case->id, 'event' => 'new_question']);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->call('redactCase')
            ->assertHasNoErrors();

        $case->refresh();
        $message->refresh();
        $answer->refresh();
        $this->assertSame(RedactionManager::PLACEHOLDER, $case->subject);
        $this->assertSame(RedactionManager::PLACEHOLDER, $case->question);
        $this->assertSame(RedactionManager::PLACEHOLDER, $case->context);
        $this->assertSame(RedactionManager::PLACEHOLDER, $message->body);
        $this->assertSame(RedactionManager::PLACEHOLDER, $answer->body_markdown);
        $this->assertNotNull($case->redacted_at);
        $this->assertSame($dis->id, $case->redacted_by);
        $this->assertSame(4, Redaction::query()->where('target_type', ConsultationCase::class)->where('target_id', $case->id)->count());
        $this->assertSame(1, Redaction::query()->where('target_type', CaseMessage::class)->where('target_id', $message->id)->count());
        $this->assertSame(1, Redaction::query()->where('target_type', CaseAnswerRevision::class)->where('target_id', $answer->id)->count());
        $this->assertNotNull($attachment->fresh()->revoked_at);
        Storage::disk('local')->assertExists($attachment->path);

        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertForbidden();
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertForbidden();
        $this->assertDatabaseHas('consultation_cases', ['id' => $case->id]);
        $this->actingAs($requester)->withSession(['account_session_version' => $requester->session_version]);
        Livewire::test(CaseIndex::class)
            ->assertDontSee(RedactionManager::PLACEHOLDER)
            ->set('search', 'Sensitive patient detail')
            ->assertDontSee('Sensitive case subject');

        Livewire::test(NotificationIndex::class)
            ->assertDontSee('มีคำถามใหม่ในคิวทีม DIS');
        $this->actingAs($dis)->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('attachments.show', ['attachment' => $attachment->id]))
            ->assertForbidden();
    }

    public function test_only_active_dis_can_redact_content(): void
    {
        $requester = User::factory()->create();
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id]);

        try {
            app(RedactionManager::class)->redactCase($case->id, $admin);
            $this->fail('Admin without DIS must not redact a case');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $admin->update(['roles' => ['requester', 'admin', 'dis']]);
        $admin->update(['is_active' => false]);
        try {
            app(RedactionManager::class)->redactCase($case->id, $admin);
            $this->fail('Suspended DIS must not redact a case');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_stale_case_and_answer_writes_cannot_restore_redacted_content(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id]);
        $answer = CaseAnswerRevision::create([
            'consultation_case_id' => $case->id,
            'author_id' => $dis->id,
            'version' => 1,
            'body_markdown' => 'Old sensitive answer',
        ]);
        $case->update(['answer_version' => 1]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $staleAnswer = Livewire::test(CaseShow::class, ['case' => $case->id]);
        app(RedactionManager::class)->redactAnswer($answer->id, $dis);
        $staleAnswer->set('answer', 'Old sensitive answer')->call('saveAnswerDraft')->assertHasErrors('answer');
        $this->assertSame(RedactionManager::PLACEHOLDER, $answer->fresh()->body_markdown);

        $staleCase = Livewire::test(CaseShow::class, ['case' => $case->id]);
        app(RedactionManager::class)->redactCase($case->id, $dis);
        $staleCase->set('message', 'Old sensitive message')->call('sendMessage')->assertHasErrors('case');
        $this->assertDatabaseMissing('case_messages', ['body' => 'Old sensitive message']);
    }

    public function test_dis_redaction_withdraws_article_history_revokes_files_and_rejects_stale_save(): void
    {
        Storage::fake('local');
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $member = User::factory()->create();
        $article = Article::create(['author_id' => $dis->id, 'revision_version' => 2, 'status' => 'published']);
        $oldRevision = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'version' => 1,
            'title' => 'Old sensitive title',
            'body_markdown' => 'Old sensitive article body',
        ]);
        $publishedRevision = ArticleRevision::create([
            'article_id' => $article->id,
            'author_id' => $dis->id,
            'approved_by' => $dis->id,
            'version' => 2,
            'title' => 'Published sensitive title',
            'body_markdown' => 'Published sensitive article body',
            'approved_at' => now(),
        ]);
        $article->update(['published_revision_id' => $publishedRevision->id]);
        app(AttachmentManager::class)->store($publishedRevision, [UploadedFile::fake()->create('article.pdf', 20, 'application/pdf')], $dis);
        $attachment = $publishedRevision->attachments()->firstOrFail();

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        $staleArticle = Livewire::test(ArticleShow::class, ['article' => $article->id]);
        app(RedactionManager::class)->redactArticle($article->id, $dis);

        $article->refresh();
        $this->assertSame('withdrawn', $article->status);
        $this->assertNull($article->published_revision_id);
        $this->assertNotNull($article->redacted_at);
        $this->assertSame(RedactionManager::PLACEHOLDER, $oldRevision->fresh()->body_markdown);
        $this->assertSame(RedactionManager::PLACEHOLDER, $publishedRevision->fresh()->title);
        $this->assertNotNull($attachment->fresh()->revoked_at);
        Storage::disk('local')->assertExists($attachment->path);
        $staleArticle->set('title', 'Old sensitive title')->set('body', 'Old sensitive article body')->call('saveDraft')->assertHasErrors('article');

        $this->actingAs($member)->withSession(['account_session_version' => $member->session_version]);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('articles.show', ['article' => $article->id]))
            ->assertForbidden();
        Livewire::test(\App\Livewire\Articles\Index::class)
            ->set('search', 'Published sensitive article body')
            ->assertDontSee('Published sensitive title');
        $this->actingAs($member)->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('attachments.show', ['attachment' => $attachment->id]))
            ->assertForbidden();
    }
}
