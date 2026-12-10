<?php

namespace App\Livewire\Articles;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Services\AttachmentManager;
use App\Services\ArticleHistoryRecorder;
use App\Services\KeywordTagManager;
use App\Support\QuestionTypeCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads;

    public string $title = '';

    public string $body = '';

    public string $tagSearch = '';

    public array $selectedTagNames = [];

    public array $selectedQuestionTypes = [];

    public string $otherQuestionTypeDetail = '';

    public array $articleReferences = [];

    public array $files = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()->hasRole('dis'), 403);
    }

    public function submit(): void
    {
        $this->saveArticle(false);
    }

    public function publish(): void
    {
        $this->saveArticle(true);
    }

    private function saveArticle(bool $publish): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        try {
            $this->normalizeArticleReferences();
            $data = $this->validate([
                'title' => ['required', 'string', 'max:200'],
                'body' => ['required', 'string', 'max:30000'],
                'selectedTagNames' => ['array', 'max:20'],
                'selectedTagNames.*' => ['string', 'max:120'],
                'selectedQuestionTypes' => ['array', 'max:20'],
                'selectedQuestionTypes.*' => ['string', Rule::in(QuestionTypeCatalog::values())],
                'otherQuestionTypeDetail' => ['nullable', 'string', 'max:1000'],
                'articleReferences' => ['array', 'max:50'],
                'articleReferences.*.citation' => ['required', 'string', 'max:2000'],
                'articleReferences.*.url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
                ...(new AttachmentManager())->rules(),
            ]);
            $files = $this->files;
            $tagNames = $this->selectedTagNames;
            $questionTypes = array_values(array_unique($this->selectedQuestionTypes));
            $otherQuestionTypeDetail = trim($this->otherQuestionTypeDetail);
            if (in_array(QuestionTypeCatalog::OTHER, $questionTypes, true) && $otherQuestionTypeDetail === '') {
                throw ValidationException::withMessages([
                    'otherQuestionTypeDetail' => 'กรุณาระบุรายละเอียดเมื่อเลือกประเภทอื่นๆ',
                ]);
            }
            $references = $this->articleReferences;
            unset($data['files']);
            $article = DB::transaction(function () use ($data, $user, $files, $tagNames, $questionTypes, $otherQuestionTypeDetail, $references, $publish): Article {
                $article = Article::create([
                    'author_id' => $user->id,
                    'revision_version' => 1,
                    'status' => 'draft',
                ]);
                $revision = ArticleRevision::create([
                    'article_id' => $article->id,
                    'author_id' => $user->id,
                    'version' => 1,
                    'title' => $data['title'],
                    'body_markdown' => $data['body'],
                    'approved_by' => $publish ? $user->id : null,
                    'approved_at' => $publish ? now() : null,
                ]);
                app(KeywordTagManager::class)->syncArticleRevision($revision, $tagNames);
                foreach ($questionTypes as $type) {
                    $revision->questionTypeSelections()->create([
                        'type' => $type,
                        'other_detail' => $type === QuestionTypeCatalog::OTHER ? $otherQuestionTypeDetail : null,
                    ]);
                }
                foreach ($references as $position => $reference) {
                    $revision->references()->create([
                        'citation' => $reference['citation'],
                        'url' => $reference['url'] !== '' ? $reference['url'] : null,
                        'position' => $position,
                    ]);
                }
                app(AttachmentManager::class)->store($revision, $files, $user);
                if ($publish) {
                    $article->update(['status' => 'published', 'published_revision_id' => $revision->id]);
                }
                app(ArticleHistoryRecorder::class)->record($article, $user, $publish ? 'published' : 'edited', $revision->title);

                return $article;
            });
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: ($publish ? 'เผยแพร่บทความ' : 'บันทึกฉบับร่าง').'ไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            $this->dispatch('dis-focus-validation', field: $field);

            throw $exception;
        }

        $this->reset('files');

        session()->flash('dis_toast', [
            'type' => 'success',
            'message' => $publish ? 'เผยแพร่บทความสำเร็จ' : 'บันทึกฉบับร่างสำเร็จ กำลังเปิดบทความ',
        ]);
        $this->redirectRoute('articles.show', ['article' => $article->id]);
    }

    public function addArticleReference(): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        $this->articleReferences[] = ['citation' => '', 'url' => ''];
    }

    public function removeArticleReference(int $index): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        if (array_key_exists($index, $this->articleReferences)) {
            unset($this->articleReferences[$index]);
            $this->articleReferences = array_values($this->articleReferences);
        }
    }

    public function addTag(?string $tagName = null): void
    {
        $manager = app(KeywordTagManager::class);
        $values = $manager->normalizedValues($tagName ?? $this->tagSearch);
        validator(['tagSearch' => $values['name']], ['tagSearch' => ['required', 'string', 'max:120']])->validate();
        $canonicalName = $manager->canonicalName($values['name']);

        if (! collect($this->selectedTagNames)->contains(fn (string $name): bool => $manager->normalizedValues($name)['normalized_name'] === $values['normalized_name'])) {
            $this->selectedTagNames[] = $canonicalName;
        }

        $this->reset('tagSearch');
    }

    public function removeTag(string $tagName): void
    {
        $manager = app(KeywordTagManager::class);
        $normalizedName = $manager->normalizedValues($tagName)['normalized_name'];
        $this->selectedTagNames = array_values(array_filter(
            $this->selectedTagNames,
            fn (string $name): bool => $manager->normalizedValues($name)['normalized_name'] !== $normalizedName,
        ));
    }

    private function normalizeArticleReferences(): void
    {
        if (! is_array($this->articleReferences)) {
            $this->articleReferences = [];

            return;
        }

        $this->articleReferences = array_values(array_map(
            fn ($reference): array => is_array($reference) ? [
                'citation' => trim((string) ($reference['citation'] ?? '')),
                'url' => trim((string) ($reference['url'] ?? '')),
            ] : ['citation' => '', 'url' => ''],
            $this->articleReferences,
        ));
    }

    public function render()
    {
        return view('livewire.articles.create', [
            'tagSuggestions' => app(KeywordTagManager::class)->suggestions($this->tagSearch),
            'questionTypeOptions' => QuestionTypeCatalog::options(),
        ])->layout('components.layouts.auth');
    }
}
