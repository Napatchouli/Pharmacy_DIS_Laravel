<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\News;
use App\Models\NewsRevision;
use App\Models\Redaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class NewsDeletionManager
{
    /**
     * Remove all business data for a news item while retaining a tombstone,
     * title-bearing history, and retryable storage paths.
     *
     * @return array<int, array{disk: string, path: string}>
     */
    public function delete(int $newsId, User $actor): array
    {
        $this->authorizeDis($actor);

        $files = DB::transaction(function () use ($newsId, $actor): array {
            $news = News::query()->lockForUpdate()->findOrFail($newsId);

            if ($news->status === 'deleted') {
                return [];
            }

            $now = now();
            $newsKey = $news->redaction_key ?: (string) Str::uuid();
            $revisionIds = NewsRevision::query()
                ->where('news_id', $news->id)
                ->lockForUpdate()
                ->pluck('id');
            $title = NewsRevision::query()
                ->where('news_id', $news->id)
                ->orderByDesc('version')
                ->value('title') ?: 'ข่าวประกาศที่ถูกลบ';
            $attachments = $revisionIds->isEmpty()
                ? collect()
                : Attachment::query()
                    ->where('attachable_type', NewsRevision::class)
                    ->whereIn('attachable_id', $revisionIds)
                    ->lockForUpdate()
                    ->get(['id', 'disk', 'path']);

            foreach ($attachments as $attachment) {
                DB::table('news_deletion_files')->insertOrIgnore([
                    'news_id' => $news->id,
                    'disk' => $attachment->disk,
                    'path' => $attachment->path,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            Redaction::query()
                ->where(function ($query) use ($news, $revisionIds, $attachments): void {
                    $query->where(function ($newsQuery) use ($news): void {
                        $newsQuery
                            ->where('target_type', News::class)
                            ->where('target_id', $news->id);
                    });

                    if ($revisionIds->isNotEmpty()) {
                        $query->orWhere(function ($revisionQuery) use ($revisionIds): void {
                            $revisionQuery
                                ->where('target_type', NewsRevision::class)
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

            $news->forceFill([
                'status' => 'deleted',
                'published_revision_id' => null,
                'redaction_key' => $newsKey,
                'redacted_by' => $actor->id,
                'redacted_at' => $now,
            ])->save();

            Redaction::query()->create([
                'target_type' => News::class,
                'target_id' => $news->id,
                'target_key' => $newsKey,
                'field' => 'news_deleted',
                'redacted_by' => $actor->id,
                'redacted_at' => $now,
            ]);
            app(NewsHistoryRecorder::class)->record($news, $actor, 'deleted', $title);

            if ($attachments->isNotEmpty()) {
                Attachment::query()->whereIn('id', $attachments->pluck('id'))->delete();
            }
            if ($revisionIds->isNotEmpty()) {
                NewsRevision::query()->whereIn('id', $revisionIds)->delete();
            }

            return $attachments
                ->map(fn (Attachment $attachment): array => [
                    'disk' => (string) $attachment->disk,
                    'path' => (string) $attachment->path,
                ])
                ->all();
        });

        // Retry pending storage cleanup even when the tombstone already exists.
        $this->deletePendingFiles($newsId);

        return $files;
    }

    private function deletePendingFiles(int $newsId): void
    {
        $pending = DB::table('news_deletion_files')
            ->where('news_id', $newsId)
            ->whereNull('deleted_at')
            ->get(['id', 'disk', 'path']);

        foreach ($pending as $file) {
            try {
                $deleted = Storage::disk((string) $file->disk)->delete((string) $file->path);
            } catch (Throwable $exception) {
                Log::warning('DIS news deletion file cleanup failed', [
                    'news_id' => $newsId,
                    'file_id' => $file->id,
                    'error' => $exception->getMessage(),
                ]);
                continue;
            }

            if ($deleted) {
                DB::table('news_deletion_files')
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
