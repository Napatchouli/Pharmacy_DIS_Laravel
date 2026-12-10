<?php

namespace App\Livewire\News;

use App\Models\Attachment;
use App\Models\News;
use App\Models\NewsRevision;
use App\Services\NewsDeletionManager;
use App\Services\NewsHistoryRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Show extends Component
{
    public News $newsRecord;

    public string $title = '';

    public string $body = '';

    public int $revisionVersion = 0;

    public function mount(int $news): void
    {
        $this->newsRecord = $this->loadAuthorizedNews($news);
        $this->syncEditorState();
    }

    public function saveDraft(): void
    {
        $this->saveCurrentDraft(false);
    }

    public function publish(): void
    {
        $this->saveCurrentDraft(true);
    }

    public function deleteNews(): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        app(NewsDeletionManager::class)->delete($this->newsRecord->id, $user);
        session()->flash('dis_toast', [
            'type' => 'success',
            'message' => 'ลบข่าวประกาศสำเร็จ',
        ]);
        $this->redirectRoute('news.index');
    }

    private function saveCurrentDraft(bool $publish): void
    {
        try {
            $data = $this->validate([
                'title' => ['required', 'string', 'max:200'],
                'body' => ['required', 'string', 'max:30000'],
            ]);
            $user = $this->authorizeDis();

            DB::transaction(function () use ($data, $publish, $user): void {
                $news = News::query()->lockForUpdate()->with('latestRevision.attachments')->findOrFail($this->newsRecord->id);
                if ($news->redacted_at !== null || ! in_array($news->status, ['draft', 'published'], true)) {
                    throw ValidationException::withMessages(['news' => 'ข่าวนี้ไม่สามารถแก้ไขได้']);
                }

                $revision = $news->latestRevision;
                if (! $revision || (int) $news->revision_version !== $this->revisionVersion) {
                    throw ValidationException::withMessages(['news' => 'มีฉบับข่าวใหม่กว่า กรุณาโหลดฉบับล่าสุดก่อนบันทึก']);
                }
                if ($revision->cover_attachment_id === null) {
                    throw ValidationException::withMessages(['news' => 'ข่าวต้องมีภาพปกขนาด 1200 × 675 px ก่อนเผยแพร่']);
                }

                $hasPendingDraft = $news->published_revision_id === null
                    || (int) $revision->id !== (int) $news->published_revision_id;

                if (! $publish && $news->status === 'published' && ! $hasPendingDraft) {
                    $revision = $this->cloneRevision($news, $revision, $user);
                }

                if ($publish && ! $hasPendingDraft) {
                    $revision = $this->cloneRevision($news, $revision, $user);
                }

                $revision->forceFill([
                    'title' => $data['title'],
                    'body_markdown' => $data['body'],
                    'approved_by' => $publish ? $user->id : null,
                    'approved_at' => $publish ? now() : null,
                ])->save();

                if ($publish) {
                    $news->forceFill([
                        'status' => 'published',
                        'published_revision_id' => $revision->id,
                        'first_published_at' => $news->first_published_at ?? now(),
                    ])->save();
                }

                app(NewsHistoryRecorder::class)->record($news, $user, $publish ? 'published' : 'edited', $revision->title);
            });

            $this->newsRecord = $this->loadAuthorizedNews($this->newsRecord->id);
            $this->syncEditorState();
        } catch (ValidationException $exception) {
            $this->dispatch('dis-toast', type: 'error', message: ($publish ? 'เผยแพร่ข่าว' : 'บันทึกร่างข่าว').'ไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            throw $exception;
        }

        $this->dispatch('dis-toast', type: 'success', message: $publish ? 'เผยแพร่ข่าวประกาศสำเร็จ' : 'บันทึกฉบับร่างข่าวสำเร็จ');
    }

    private function cloneRevision(News $news, NewsRevision $source, \App\Models\User $user): NewsRevision
    {
        $revision = NewsRevision::query()->create([
            'news_id' => $news->id,
            'author_id' => $user->id,
            'version' => (int) $news->revision_version + 1,
            'title' => $source->title,
            'body_markdown' => $source->body_markdown,
        ]);

        $coverAttachmentId = null;
        foreach ($source->attachments as $attachment) {
            $copy = Attachment::query()->create([
                'attachable_type' => NewsRevision::class,
                'attachable_id' => $revision->id,
                'uploaded_by' => $attachment->uploaded_by,
                'disk' => $attachment->disk,
                'path' => $attachment->path,
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size' => $attachment->size,
                'sha256' => $attachment->sha256,
                'purpose' => $attachment->purpose,
            ]);

            if ((int) $attachment->id === (int) $source->cover_attachment_id) {
                $coverAttachmentId = $copy->id;
            }
        }

        if ($coverAttachmentId === null) {
            throw ValidationException::withMessages(['news' => 'ไม่พบภาพปกฉบับล่าสุด กรุณาตรวจสอบข่าวก่อนบันทึก']);
        }

        $revision->forceFill(['cover_attachment_id' => $coverAttachmentId])->save();
        $news->forceFill(['revision_version' => $revision->version])->save();

        return $revision;
    }

    private function syncEditorState(): void
    {
        $user = auth()->user()?->fresh();
        $revision = $user?->is_active && $user->hasRole('dis')
            ? ($this->newsRecord->latestRevision ?? $this->newsRecord->publishedRevision)
            : $this->newsRecord->publishedRevision;
        $this->revisionVersion = (int) $this->newsRecord->revision_version;
        $this->title = $revision?->title ?? '';
        $this->body = $revision?->body_markdown ?? '';
    }

    private function loadAuthorizedNews(int $newsId): News
    {
        $user = auth()->user()?->fresh();
        $with = [
            'author',
            'publishedRevision.author',
            'publishedRevision.coverAttachment',
            'publishedRevision.fileAttachments',
        ];
        if ($user?->is_active && $user->hasRole('dis')) {
            $with = array_merge($with, [
                'latestRevision.author',
                'latestRevision.attachments',
                'latestRevision.coverAttachment',
                'latestRevision.fileAttachments',
            ]);
        }

        $news = News::query()->with($with)->findOrFail($newsId);
        abort_unless(
            $user?->is_active
                && $news->redacted_at === null
                && in_array($news->status, ['draft', 'published'], true)
                && ($user->hasRole('dis') || ($news->status === 'published' && $news->published_revision_id !== null)),
            403,
        );

        return $news;
    }

    private function authorizeDis(): \App\Models\User
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        return $user;
    }

    public function render()
    {
        $user = auth()->user()?->fresh();
        $isDisTeam = $user?->is_active && $user->hasRole('dis');

        return view('livewire.news.show', [
            'news' => $this->newsRecord,
            'isDisTeam' => $isDisTeam,
        ])->layout('components.layouts.auth');
    }
}
