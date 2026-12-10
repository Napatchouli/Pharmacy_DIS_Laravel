<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\Attachment;
use App\Models\Redaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleDeletionManager
{
    /**
     * Delete article content while retaining a tombstone and the minimum
     * deletion evidence needed to enforce the deletion after a restore.
     *
     * @return array<int, array{disk: string, path: string}>
     */
    public function delete(int $articleId, User $actor): array
    {
        $this->authorizeDis($actor);

        $files = DB::transaction(function () use ($articleId, $actor): array {
            $article = Article::query()->lockForUpdate()->findOrFail($articleId);

            if ($article->status === 'deleted') {
                return [];
            }

            $now = now();
            $articleKey = $article->redaction_key ?: (string) Str::uuid();
            $revisionIds = ArticleRevision::query()
                ->where('article_id', $article->id)
                ->lockForUpdate()
                ->pluck('id');
            $attachments = $revisionIds->isEmpty()
                ? collect()
                : Attachment::query()
                    ->where('attachable_type', ArticleRevision::class)
                    ->whereIn('attachable_id', $revisionIds)
                    ->lockForUpdate()
                    ->get(['id', 'disk', 'path']);

            // A deletion supersedes any older field-level redactions for the
            // article. Keep one tombstone record so old backups can be
            // prevented from reopening this article without retaining content.
            Redaction::query()
                ->where(function ($query) use ($article, $revisionIds, $attachments): void {
                    $query->where(function ($articleQuery) use ($article): void {
                        $articleQuery
                            ->where('target_type', Article::class)
                            ->where('target_id', $article->id);
                    });

                    if ($revisionIds->isNotEmpty()) {
                        $query->orWhere(function ($revisionQuery) use ($revisionIds): void {
                            $revisionQuery
                                ->where('target_type', ArticleRevision::class)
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

            $article->forceFill([
                'status' => 'deleted',
                'published_revision_id' => null,
                'redaction_key' => $articleKey,
                'redacted_by' => $actor->id,
                'redacted_at' => $now,
            ])->save();

            Redaction::query()->create([
                'target_type' => Article::class,
                'target_id' => $article->id,
                'target_key' => $articleKey,
                'field' => 'article_deleted',
                'redacted_by' => $actor->id,
                'redacted_at' => $now,
            ]);
            app(ArticleHistoryRecorder::class)->recordDeletion($article->id, $actor);

            if ($revisionIds->isNotEmpty()) {
                DB::table('keyword_taggables')
                    ->where('taggable_type', ArticleRevision::class)
                    ->whereIn('taggable_id', $revisionIds)
                    ->delete();
                DB::table('article_references')
                    ->whereIn('article_revision_id', $revisionIds)
                    ->delete();
                Attachment::query()
                    ->whereIn('id', $attachments->pluck('id'))
                    ->delete();
                ArticleRevision::query()->whereIn('id', $revisionIds)->delete();
            }

            return $attachments
                ->map(fn (Attachment $attachment): array => [
                    'disk' => (string) $attachment->disk,
                    'path' => (string) $attachment->path,
                ])
                ->all();
        });

        foreach ($files as $file) {
            Storage::disk($file['disk'])->delete($file['path']);
        }

        return $files;
    }

    private function authorizeDis(User $actor): void
    {
        abort_unless($actor->is_active && $actor->hasRole('dis'), 403);
    }
}
