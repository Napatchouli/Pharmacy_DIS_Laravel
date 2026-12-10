<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleHistory;
use App\Models\User;

class ArticleHistoryRecorder
{
    public const DELETED_TITLE = 'บทความที่ลบแล้ว';

    public function record(Article $article, User $actor, string $action, string $title): ArticleHistory
    {
        return ArticleHistory::query()->create([
            'article_id' => $article->id,
            'actor_id' => $actor->id,
            'username' => $actor->username,
            'action' => $action,
            'title' => $title,
            'occurred_at' => now(),
        ]);
    }

    public function recordDeletion(int $articleId, User $actor): ArticleHistory
    {
        ArticleHistory::query()
            ->where('article_id', $articleId)
            ->update(['title' => self::DELETED_TITLE]);

        return ArticleHistory::query()->create([
            'article_id' => $articleId,
            'actor_id' => $actor->id,
            'username' => $actor->username,
            'action' => 'deleted',
            'title' => self::DELETED_TITLE,
            'occurred_at' => now(),
        ]);
    }
}
