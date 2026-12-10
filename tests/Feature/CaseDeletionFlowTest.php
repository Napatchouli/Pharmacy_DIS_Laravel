<?php

namespace Tests\Feature;

use App\Livewire\Cases\Index as CaseIndex;
use App\Livewire\Cases\Show as CaseShow;
use App\Livewire\History\Index as HistoryIndex;
use App\Models\Attachment;
use App\Models\CaseAnswerHistory;
use App\Models\CaseAnswerReference;
use App\Models\CaseAnswerRevision;
use App\Models\CaseAssignmentEvent;
use App\Models\CaseMessage;
use App\Models\CaseNotification;
use App\Models\CaseQuestionType;
use App\Models\ConsultationCase;
use App\Models\KeywordTag;
use App\Models\Redaction;
use App\Models\User;
use App\Services\CaseAnswerHistoryRecorder;
use App\Services\CaseDeletionManager;
use App\Services\RedactionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CaseDeletionFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dis_deletes_case_business_data_keeps_tombstone_and_records_one_history_row(): void
    {
        Storage::fake('local');
        $requester = User::factory()->create();
        $dis = User::factory()->create([
            'roles' => ['requester', 'dis'],
            'username' => 'delete-dis',
        ]);
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'assignee_id' => $dis->id,
            'subject' => 'คำถามที่ต้องลบ',
            'question' => 'รายละเอียดคำถามที่ต้องลบ',
            'context' => 'บริบทที่ต้องลบ',
            'status' => 'in_progress',
        ]);
        $message = CaseMessage::create([
            'consultation_case_id' => $case->id,
            'sender_id' => $requester->id,
            'body' => 'ข้อความสนทนาที่ต้องลบ',
        ]);
        $revision = CaseAnswerRevision::create([
            'consultation_case_id' => $case->id,
            'author_id' => $dis->id,
            'version' => 1,
            'body_markdown' => 'คำตอบที่ต้องลบ',
            'approved_at' => now(),
        ]);
        CaseAnswerReference::create([
            'case_answer_revision_id' => $revision->id,
            'citation' => 'แหล่งอ้างอิงที่ต้องลบ',
            'url' => 'https://example.test/reference',
            'position' => 0,
        ]);
        CaseAssignmentEvent::create([
            'consultation_case_id' => $case->id,
            'actor_id' => $dis->id,
            'assignee_id' => $dis->id,
            'event' => 'accepted',
        ]);
        CaseNotification::create([
            'recipient_id' => $dis->id,
            'consultation_case_id' => $case->id,
            'event' => 'new_question',
        ]);
        CaseQuestionType::create([
            'consultation_case_id' => $case->id,
            'type' => 'availability',
        ]);
        $tag = KeywordTag::create([
            'name' => 'แท็กร่วม',
            'normalized_name' => 'แท็กร่วม',
        ]);
        $case->keywordTags()->attach($tag->id);

        app(CaseAnswerHistoryRecorder::class)->recordApproval($case, $revision, $dis);
        $caseAttachment = Attachment::create([
            'attachable_type' => ConsultationCase::class,
            'attachable_id' => $case->id,
            'uploaded_by' => $requester->id,
            'disk' => 'local',
            'path' => 'attachments/case/one.pdf',
            'original_name' => 'one.pdf',
            'mime_type' => 'application/pdf',
            'size' => 20,
            'sha256' => hash('sha256', 'case'),
        ]);
        $messageAttachment = Attachment::create([
            'attachable_type' => CaseMessage::class,
            'attachable_id' => $message->id,
            'uploaded_by' => $requester->id,
            'disk' => 'local',
            'path' => 'attachments/message/one.pdf',
            'original_name' => 'one.pdf',
            'mime_type' => 'application/pdf',
            'size' => 20,
            'sha256' => hash('sha256', 'message'),
        ]);
        $revisionAttachment = Attachment::create([
            'attachable_type' => CaseAnswerRevision::class,
            'attachable_id' => $revision->id,
            'uploaded_by' => $dis->id,
            'disk' => 'local',
            'path' => 'attachments/revision/one.pdf',
            'original_name' => 'one.pdf',
            'mime_type' => 'application/pdf',
            'size' => 20,
            'sha256' => hash('sha256', 'revision'),
        ]);
        foreach ([$caseAttachment, $messageAttachment, $revisionAttachment] as $attachment) {
            Storage::disk('local')->put($attachment->path, 'synthetic attachment');
        }

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->call('deleteCase')
            ->assertRedirect(route('cases.index'));

        $case->refresh();
        $this->assertSame('deleted', $case->status);
        $this->assertSame(RedactionManager::PLACEHOLDER, $case->subject);
        $this->assertSame(RedactionManager::PLACEHOLDER, $case->question);
        $this->assertSame(RedactionManager::PLACEHOLDER, $case->context);
        $this->assertNull($case->assignee_id);
        $this->assertDatabaseHas('redactions', [
            'target_type' => ConsultationCase::class,
            'target_id' => $case->id,
            'field' => 'case_deleted',
            'redacted_by' => $dis->id,
        ]);
        $this->assertDatabaseMissing('case_messages', ['id' => $message->id]);
        $this->assertDatabaseMissing('case_answer_revisions', ['id' => $revision->id]);
        $this->assertDatabaseMissing('case_answer_references', ['case_answer_revision_id' => $revision->id]);
        $this->assertDatabaseMissing('attachments', ['id' => $caseAttachment->id]);
        $this->assertDatabaseMissing('attachments', ['id' => $messageAttachment->id]);
        $this->assertDatabaseMissing('attachments', ['id' => $revisionAttachment->id]);
        $this->assertDatabaseMissing('case_notifications', ['consultation_case_id' => $case->id]);
        $this->assertDatabaseMissing('case_assignment_events', ['consultation_case_id' => $case->id]);
        $this->assertDatabaseMissing('consultation_case_question_types', ['consultation_case_id' => $case->id]);
        $this->assertDatabaseMissing('keyword_taggables', [
            'taggable_type' => ConsultationCase::class,
            'taggable_id' => $case->id,
        ]);
        $this->assertDatabaseHas('keyword_tags', ['id' => $tag->id]);
        foreach ([$caseAttachment, $messageAttachment, $revisionAttachment] as $attachment) {
            Storage::disk('local')->assertMissing($attachment->path);
            $this->assertDatabaseHas('case_deletion_files', [
                'consultation_case_id' => $case->id,
                'disk' => 'local',
                'path' => $attachment->path,
            ]);
        }

        $history = CaseAnswerHistory::query()->where('consultation_case_id', $case->id)->get();
        $this->assertCount(2, $history);
        $this->assertSame(['approved', 'deleted'], $history->pluck('action')->all());
        $this->assertSame(['เคสที่ปกปิดแล้ว'], $history->pluck('subject')->unique()->values()->all());
        $this->assertSame('delete-dis', $history->last()->username);
        $this->assertNull($history->last()->answer_revision_id);

        $this->withoutMiddleware(\App\Http\Middleware\EnsureAccountSession::class)
            ->get(route('cases.show', ['case' => $case->id]))
            ->assertNotFound();
        Livewire::test(CaseIndex::class)->assertDontSee('คำถามที่ต้องลบ');
        Livewire::test(HistoryIndex::class)
            ->assertSee('เคสที่ปกปิดแล้ว')
            ->assertSee('ลบคำถาม');

        app(CaseDeletionManager::class)->delete($case->id, $dis);
        $this->assertSame(2, CaseAnswerHistory::query()->where('consultation_case_id', $case->id)->count());
    }

    public function test_deleting_case_without_answer_revision_still_records_deletion_history(): void
    {
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id]);

        app(CaseDeletionManager::class)->delete($case->id, $dis);

        $this->assertDatabaseHas('case_answer_histories', [
            'consultation_case_id' => $case->id,
            'answer_revision_id' => null,
            'actor_id' => $dis->id,
            'action' => 'deleted',
            'subject' => CaseAnswerHistoryRecorder::REDACTED_SUBJECT,
        ]);
        $this->assertDatabaseCount('case_answer_revisions', 0);
    }

    public function test_case_deletion_requires_active_dis_and_does_not_change_data_on_denial(): void
    {
        $requester = User::factory()->create();
        $case = ConsultationCase::factory()->create([
            'requester_id' => $requester->id,
            'subject' => 'ห้ามลบ',
        ]);
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $suspendedDis = User::factory()->create(['roles' => ['requester', 'dis'], 'is_active' => false]);

        foreach ([$admin, $suspendedDis] as $actor) {
            try {
                app(CaseDeletionManager::class)->delete($case->id, $actor);
                $this->fail('An unauthorized actor deleted a case');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }

        $this->assertDatabaseHas('consultation_cases', [
            'id' => $case->id,
            'subject' => 'ห้ามลบ',
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('case_answer_histories', 0);
    }

    public function test_retrying_a_deleted_case_retries_pending_storage_evidence_without_duplicate_history(): void
    {
        Storage::fake('local');
        $requester = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['requester_id' => $requester->id]);

        app(CaseDeletionManager::class)->delete($case->id, $dis);
        $path = 'attachments/retry/pending.pdf';
        Storage::disk('local')->put($path, 'synthetic attachment');
        DB::table('case_deletion_files')->insert([
            'consultation_case_id' => $case->id,
            'disk' => 'local',
            'path' => $path,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(CaseDeletionManager::class)->delete($case->id, $dis);

        Storage::disk('local')->assertMissing($path);
        $this->assertNotNull(DB::table('case_deletion_files')
            ->where('consultation_case_id', $case->id)
            ->where('path', $path)
            ->value('deleted_at'));
        $this->assertDatabaseCount('case_answer_histories', 1);
    }
}
