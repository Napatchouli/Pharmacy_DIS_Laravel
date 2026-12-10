<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\CaseAnswerRevision;
use App\Models\CaseMessage;
use App\Models\ConsultationCase;
use App\Models\Redaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CaseDeletionManager
{
    /**
     * Remove all business data for a case while retaining a tombstone,
     * history evidence, and retryable storage paths.
     *
     * @return array<int, array{disk: string, path: string}>
     */
    public function delete(int $caseId, User $actor): array
    {
        $this->authorizeDis($actor);

        $files = DB::transaction(function () use ($caseId, $actor): array {
            $case = ConsultationCase::query()->lockForUpdate()->findOrFail($caseId);
            $tombstone = Redaction::query()
                ->where('target_type', ConsultationCase::class)
                ->where('target_id', $case->id)
                ->where('field', 'case_deleted')
                ->lockForUpdate()
                ->first();

            if ($tombstone !== null || $case->status === 'deleted') {
                return [];
            }

            if ($case->redacted_at !== null) {
                throw ValidationException::withMessages([
                    'case' => 'เคสนี้ถูกปกปิดแล้ว ไม่สามารถลบซ้ำได้',
                ]);
            }

            $now = now();
            $caseKey = $case->redaction_key ?: (string) Str::uuid();
            $messageIds = CaseMessage::query()
                ->where('consultation_case_id', $case->id)
                ->lockForUpdate()
                ->pluck('id');
            $revisionIds = CaseAnswerRevision::query()
                ->where('consultation_case_id', $case->id)
                ->lockForUpdate()
                ->pluck('id');
            $attachments = Attachment::query()
                ->where(function ($query) use ($case, $messageIds, $revisionIds): void {
                    $query->where(function ($caseQuery) use ($case): void {
                        $caseQuery
                            ->where('attachable_type', ConsultationCase::class)
                            ->where('attachable_id', $case->id);
                    });

                    if ($messageIds->isNotEmpty()) {
                        $query->orWhere(function ($messageQuery) use ($messageIds): void {
                            $messageQuery
                                ->where('attachable_type', CaseMessage::class)
                                ->whereIn('attachable_id', $messageIds);
                        });
                    }

                    if ($revisionIds->isNotEmpty()) {
                        $query->orWhere(function ($revisionQuery) use ($revisionIds): void {
                            $revisionQuery
                                ->where('attachable_type', CaseAnswerRevision::class)
                                ->whereIn('attachable_id', $revisionIds);
                        });
                    }
                })
                ->lockForUpdate()
                ->get(['id', 'disk', 'path']);

            foreach ($attachments as $attachment) {
                DB::table('case_deletion_files')->insertOrIgnore([
                    'consultation_case_id' => $case->id,
                    'disk' => $attachment->disk,
                    'path' => $attachment->path,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            Redaction::query()
                ->where(function ($query) use ($case, $messageIds, $revisionIds, $attachments): void {
                    $query->where(function ($caseQuery) use ($case): void {
                        $caseQuery
                            ->where('target_type', ConsultationCase::class)
                            ->where('target_id', $case->id);
                    });

                    if ($messageIds->isNotEmpty()) {
                        $query->orWhere(function ($messageQuery) use ($messageIds): void {
                            $messageQuery
                                ->where('target_type', CaseMessage::class)
                                ->whereIn('target_id', $messageIds);
                        });
                    }

                    if ($revisionIds->isNotEmpty()) {
                        $query->orWhere(function ($revisionQuery) use ($revisionIds): void {
                            $revisionQuery
                                ->where('target_type', CaseAnswerRevision::class)
                                ->whereIn('target_id', $revisionIds);
                        });
                    }

                    if ($attachments->isNotEmpty()) {
                        $query->orWhere(function ($attachmentQuery) use ($attachments): void {
                            $attachmentQuery
                                ->where('target_type', Attachment::class)
                                ->whereIn('target_id', $attachments->pluck('id'));
                        });
                    }
                })
                ->delete();

            $case->forceFill([
                'subject' => RedactionManager::PLACEHOLDER,
                'question' => RedactionManager::PLACEHOLDER,
                'context' => RedactionManager::PLACEHOLDER,
                'assignee_id' => null,
                'status' => 'deleted',
                'answer_version' => 0,
                'redaction_key' => $caseKey,
                'redacted_by' => $actor->id,
                'redacted_at' => $now,
            ])->save();

            Redaction::query()->create([
                'target_type' => ConsultationCase::class,
                'target_id' => $case->id,
                'target_key' => $caseKey,
                'field' => 'case_deleted',
                'redacted_by' => $actor->id,
                'redacted_at' => $now,
            ]);

            app(CaseAnswerHistoryRecorder::class)->recordDeletion($case, $actor);

            DB::table('case_notifications')->where('consultation_case_id', $case->id)->delete();
            DB::table('case_assignment_events')->where('consultation_case_id', $case->id)->delete();
            DB::table('consultation_case_question_types')->where('consultation_case_id', $case->id)->delete();
            DB::table('keyword_taggables')
                ->where('taggable_type', ConsultationCase::class)
                ->where('taggable_id', $case->id)
                ->delete();

            if ($revisionIds->isNotEmpty()) {
                DB::table('case_answer_references')->whereIn('case_answer_revision_id', $revisionIds)->delete();
            }
            if ($attachments->isNotEmpty()) {
                Attachment::query()->whereIn('id', $attachments->pluck('id'))->delete();
            }
            if ($messageIds->isNotEmpty()) {
                CaseMessage::query()->whereIn('id', $messageIds)->delete();
            }
            if ($revisionIds->isNotEmpty()) {
                CaseAnswerRevision::query()->whereIn('id', $revisionIds)->delete();
            }

            return $attachments
                ->map(fn (Attachment $attachment): array => [
                    'disk' => (string) $attachment->disk,
                    'path' => (string) $attachment->path,
                ])
                ->all();
        });

        $this->deletePendingFiles($caseId);

        return $files;
    }

    private function deletePendingFiles(int $caseId): void
    {
        $pending = DB::table('case_deletion_files')
            ->where('consultation_case_id', $caseId)
            ->whereNull('deleted_at')
            ->get(['id', 'disk', 'path']);

        foreach ($pending as $file) {
            try {
                $deleted = Storage::disk((string) $file->disk)->delete((string) $file->path);
            } catch (Throwable $exception) {
                Log::warning('DIS case deletion file cleanup failed', [
                    'case_id' => $caseId,
                    'file_id' => $file->id,
                    'error' => $exception->getMessage(),
                ]);
                continue;
            }

            if ($deleted) {
                DB::table('case_deletion_files')
                    ->where('id', $file->id)
                    ->update(['deleted_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    private function authorizeDis(User $actor): void
    {
        abort_unless($actor->is_active && $actor->hasRole('dis'), 403);
    }
}
