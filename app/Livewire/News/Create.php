<?php

namespace App\Livewire\News;

use App\Models\News;
use App\Models\NewsRevision;
use App\Services\AttachmentManager;
use App\Services\NewsHistoryRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads;

    public string $title = '';

    public string $body = '';

    public $cover = null;

    public array $files = [];

    public function mount(): void
    {
        $this->authorizeDis();
    }

    public function submit(): void
    {
        $this->saveNews(false);
    }

    public function publish(): void
    {
        $this->saveNews(true);
    }

    private function saveNews(bool $publish): void
    {
        $user = $this->authorizeDis();

        try {
            $data = $this->validate([
                'title' => ['required', 'string', 'max:200'],
                'body' => ['required', 'string', 'max:30000'],
                'cover' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048', 'dimensions:width=1200,height=675'],
                ...(new AttachmentManager())->rules(),
            ]);
            $cover = $this->cover;
            $files = $this->files;

            $news = DB::transaction(function () use ($data, $cover, $files, $user, $publish): News {
                $publishedAt = $publish ? now() : null;
                $news = News::query()->create([
                    'author_id' => $user->id,
                    'revision_version' => 1,
                    'status' => 'draft',
                ]);
                $revision = NewsRevision::query()->create([
                    'news_id' => $news->id,
                    'author_id' => $user->id,
                    'version' => 1,
                    'title' => $data['title'],
                    'body_markdown' => $data['body'],
                    'approved_by' => $publish ? $user->id : null,
                    'approved_at' => $publishedAt,
                ]);
                $attachments = app(AttachmentManager::class);
                $attachments->store($revision, [$cover], $user, 'cover');
                $coverAttachment = $revision->attachments()->where('purpose', 'cover')->latest('id')->firstOrFail();
                $revision->forceFill(['cover_attachment_id' => $coverAttachment->id])->save();
                $attachments->store($revision, $files, $user);
                if ($publish) {
                    $news->forceFill([
                        'status' => 'published',
                        'published_revision_id' => $revision->id,
                        'first_published_at' => $publishedAt,
                    ])->save();
                }
                app(NewsHistoryRecorder::class)->record($news, $user, $publish ? 'published' : 'drafted', $revision->title);

                return $news;
            });
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: ($publish ? 'เผยแพร่ข่าวประกาศ' : 'บันทึกฉบับร่างข่าว').'ไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            if ($field !== null) {
                $this->dispatch('dis-focus-validation', field: $field);
            }

            throw $exception;
        }

        $this->reset(['cover', 'files']);
        session()->flash('dis_toast', [
            'type' => 'success',
            'message' => $publish ? 'เผยแพร่ข่าวประกาศสำเร็จ' : 'บันทึกฉบับร่างข่าวสำเร็จ กำลังเปิดข่าวประกาศ',
        ]);
        $this->redirectRoute('news.show', ['news' => $news->id]);
    }

    private function authorizeDis(): \App\Models\User
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        return $user;
    }

    public function render()
    {
        return view('livewire.news.create')->layout('components.layouts.auth');
    }
}
