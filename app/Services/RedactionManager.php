<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Attachment;
use App\Models\CaseAnswerRevision;
use App\Models\CaseMessage;
use App\Models\ConsultationCase;
use App\Models\Redaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RedactionManager
{
    public const PLACEHOLDER = '[ข้อมูลถูกปกปิด]';

    public function redactCase(int $caseId, User $actor): void
    {
        $this->authorizeDis($actor);

        DB::transaction(function () use ($caseId, $actor): void {
            $case = ConsultationCase::query()->lockForUpdate()->findOrFail($caseId);

            if ($case->redacted_at !== null) {
                app(CaseAnswerHistoryRecorder::class)->scrubForRedaction($case->id);
                return;
            }

            $this->redactContent($case, [
                'subject' => self::PLACEHOLDER,
                'question' => self::PLACEHOLDER,
                'context' => self::PLACEHOLDER,
            ], 'case', $actor);
            app(CaseAnswerHistoryRecorder::class)->scrubForRedaction($case->id);
            $this->record($case, 'subject', $actor);
            $this->record($case, 'question', $actor);
            $this->record($case, 'context', $actor);

            if ($case->keywordTags()->exists()) {
                $case->keywordTags()->detach();
                $this->record($case, 'keyword_tags', $actor);
            }

            if ($case->questionTypeSelections()->exists()) {
                $case->questionTypeSelections()->delete();
                $this->record($case, 'question_types', $actor);
            }

            $messages = CaseMessage::query()
                ->where('consultation_case_id', $case->id)
                ->lockForUpdate()
                ->get();
            foreach ($messages as $message) {
                $this->redactMessageModel($message, $actor);
            }

            $revisions = CaseAnswerRevision::query()
                ->where('consultation_case_id', $case->id)
                ->lockForUpdate()
                ->get();
            foreach ($revisions as $revision) {
                $this->redactAnswerModel($revision, $case, $actor);
            }

            $this->revokeAttachmentsFor($case, $actor);
            foreach ($messages as $message) {
                $this->revokeAttachmentsFor($message, $actor);
            }
            foreach ($revisions as $revision) {
                $this->revokeAttachmentsFor($revision, $actor);
            }
        });
    }

    public function redactMessage(int $messageId, User $actor): void
    {
        $this->authorizeDis($actor);

        DB::transaction(function () use ($messageId, $actor): void {
            $message = CaseMessage::query()->findOrFail($messageId);
            $case = ConsultationCase::query()->lockForUpdate()->findOrFail($message->consultation_case_id);
            $message = CaseMessage::query()->lockForUpdate()->findOrFail($message->id);

            if ($case->redacted_at === null) {
                $this->redactMessageModel($message, $actor);
                $this->revokeAttachmentsFor($message, $actor);
            }
        });
    }

    public function redactAnswer(int $revisionId, User $actor): void
    {
        $this->authorizeDis($actor);

        DB::transaction(function () use ($revisionId, $actor): void {
            $revision = CaseAnswerRevision::query()->findOrFail($revisionId);
            $case = ConsultationCase::query()->lockForUpdate()->findOrFail($revision->consultation_case_id);
            $revision = CaseAnswerRevision::query()->lockForUpdate()->findOrFail($revision->id);

            if ($case->redacted_at === null) {
                $this->redactAnswerModel($revision, $case, $actor);
                $this->revokeAttachmentsFor($revision, $actor);
            }
        });
    }

    public function redactArticle(int $articleId, User $actor): void
    {
        $this->authorizeDis($actor);

        DB::transaction(function () use ($articleId, $actor): void {
            $article = Article::query()->lockForUpdate()->findOrFail($articleId);

            if ($article->redacted_at !== null) {
                return;
            }

            $this->redactContent($article, [
                'status' => 'withdrawn',
                'published_revision_id' => null,
                'revision_version' => $article->revision_version + 1,
            ], 'article', $actor);

            $revisions = ArticleRevision::query()
                ->where('article_id', $article->id)
                ->lockForUpdate()
                ->get();
            foreach ($revisions as $revision) {
                if ($revision->redacted_at === null) {
                    $this->redactContent($revision, [
                        'title' => self::PLACEHOLDER,
                        'body_markdown' => self::PLACEHOLDER,
                    ], 'revision', $actor);
                }
                if ($revision->keywordTags()->exists()) {
                    $revision->keywordTags()->detach();
                    $this->record($revision, 'keyword_tags', $actor);
                }
                if ($revision->references()->exists()) {
                    $revision->references()->delete();
                    $this->record($revision, 'references', $actor);
                }
                $this->revokeAttachmentsFor($revision, $actor);
            }
        });
    }

    public function revokeAttachment(int $attachmentId, User $actor): void
    {
        $this->authorizeDis($actor);

        DB::transaction(function () use ($attachmentId, $actor): void {
            $attachment = Attachment::query()->lockForUpdate()->findOrFail($attachmentId);
            $this->revokeAttachmentModel($attachment, $actor);
        });
    }

    private function redactMessageModel(CaseMessage $message, User $actor): void
    {
        if ($message->redacted_at !== null) {
            return;
        }

        $this->redactContent($message, ['body' => self::PLACEHOLDER], 'body', $actor);
    }

    private function redactAnswerModel(CaseAnswerRevision $revision, ConsultationCase $case, User $actor): void
    {
        if ($revision->redacted_at !== null) {
            return;
        }

        $this->redactContent($revision, ['body_markdown' => self::PLACEHOLDER], 'body_markdown', $actor);
        if ($revision->references()->exists()) {
            $revision->references()->delete();
            $this->record($revision, 'references', $actor);
        }
        $case->answer_version++;
        $case->save();
    }

    private function revokeAttachmentsFor(Model $owner, User $actor): void
    {
        Attachment::query()
            ->where('attachable_type', $owner::class)
            ->where('attachable_id', $owner->getKey())
            ->whereNull('revoked_at')
            ->lockForUpdate()
            ->get()
            ->each(fn (Attachment $attachment) => $this->revokeAttachmentModel($attachment, $actor));
    }

    private function revokeAttachmentModel(Attachment $attachment, User $actor): void
    {
        if ($attachment->revoked_at !== null) {
            return;
        }

        $now = now();
        $attachment->forceFill([
            'redaction_key' => $attachment->redaction_key ?: (string) Str::uuid(),
            'redacted_by' => $actor->id,
            'redacted_at' => $now,
            'revoked_by' => $actor->id,
            'revoked_at' => $now,
        ])->save();
        $this->record($attachment, 'file', $actor, $now);
    }

    private function redactContent(Model $model, array $attributes, string $field, User $actor): void
    {
        $now = now();
        $model->forceFill($attributes + [
            'redaction_key' => $model->redaction_key ?: (string) Str::uuid(),
            'redacted_by' => $actor->id,
            'redacted_at' => $now,
        ])->save();
        $this->record($model, $field, $actor, $now);
    }

    private function record(Model $model, string $field, User $actor, $redactedAt = null): void
    {
        Redaction::query()->firstOrCreate(
            [
                'target_type' => $model::class,
                'target_id' => $model->getKey(),
                'field' => $field,
            ],
            [
                'target_key' => $model->redaction_key ?: (string) Str::uuid(),
                'redacted_by' => $actor->id,
                'redacted_at' => $redactedAt ?: now(),
            ],
        );
    }

    private function authorizeDis(User $actor): void
    {
        abort_unless($actor->is_active && $actor->hasRole('dis'), 403);
    }
}
