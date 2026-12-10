<?php

namespace App\Services;

use App\Models\News;
use App\Models\NewsHistory;
use App\Models\User;

class NewsHistoryRecorder
{
    public function record(News $news, User $actor, string $action, string $title): NewsHistory
    {
        return NewsHistory::query()->create([
            'news_id' => $news->id,
            'actor_id' => $actor->id,
            'username' => $actor->username,
            'action' => $action,
            'title' => $title,
            'occurred_at' => now(),
        ]);
    }
}
