<?php

namespace App\Livewire\Articles;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Services\AttachmentManager;
use App\Services\ArticleDeletionManager;
use App\Services\ArticleHistoryRecorder;
use App\Services\KeywordTagManager;
use App\Services\RedactionManager;
use App\Support\QuestionTypeCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use WithFileUploads;

    public Article $articleRecord;

    public string $title = '';

    public string $body = '';

    public int $revisionVersion = 0;

    public string $tagSearch = '';

    public array $selectedTagNames = [];

    public array $selectedQuestionTypes = [];

    public string $otherQuestionTypeDetail = '';

    public array $articleReferences = [];

    public array $files = [];

    public function mount(int $article): void
    {
        $this->articleRecord = $this->loadAuthorizedArticle($article);
        $this->syncEditorState();
    }

    public function saveDraft(): void
    {
        $this->saveRevision(false);
    }

    public function approve(): void
    {
        $this->saveRevision(true);
    }

    public function addArticleReference(): void
    {
        $user = auth()->user()?->fresh();
        $this->authorizeArticleEditor($user);

        $this->articleReferences[] = ['citation' => '', 'url' => ''];
    }

    public function removeArticleReference(int $index): void
    {
        $user = auth()->user()?->fresh();
        $this->authorizeArticleEditor($user);

        if (array_key_exists($index, $this->articleReferences)) {
            unset($this->articleReferences[$index]);
            $this->articleReferences = array_values($this->articleReferences);
        }
    }

    public function deleteArticle(): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        app(ArticleDeletionManager::class)->delete($this->articleRecord->id, $user);
        session()->flash('dis_toast', [
            'type' => 'success',
            'message' => 'ลบบทความสำเร็จ',
        ]);
        $this->redirectRoute('articles.index');
    }

    /** @deprecated Kept as a compatibility seam; withdrawal now deletes the article. */
    public function withdraw(): void
    {
        $this->deleteArticle();
    }

    private function saveRevision(bool $approve): void
    {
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
            $user = auth()->user()?->fresh();
            abort_unless($user?->is_active && $user->hasRole('dis'), 403);

            DB::transaction(function () use ($data, $user, $approve, $files, $tagNames, $questionTypes, $otherQuestionTypeDetail, $references): void {
                $article = Article::query()->lockForUpdate()->findOrFail($this->articleRecord->id);
                if ($article->redacted_at !== null) {
                    throw ValidationException::withMessages(['article' => 'บทความนี้ถูกปกปิดแล้ว ไม่สามารถบันทึกฉบับใหม่ได้']);
                }
                if ((int) $article->revision_version !== $this->revisionVersion) {
                    throw ValidationException::withMessages(['article' => 'มีฉบับบทความใหม่กว่า กรุณาโหลดฉบับล่าสุดก่อนบันทึก']);
                }

                $version = $article->revision_version + 1;
                $revision = ArticleRevision::create([
                    'article_id' => $article->id,
                    'author_id' => $user->id,
                    'approved_by' => $approve ? $user->id : null,
                    'version' => $version,
                    'title' => $data['title'],
                    'body_markdown' => $data['body'],
                    'approved_at' => $approve ? now() : null,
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

                $article->revision_version = $version;
                if ($approve) {
                    $article->status = 'published';
                    $article->published_revision_id = $revision->id;
                } elseif ($article->status === 'draft') {
                    $article->status = 'draft';
                }
                $article->save();
                app(ArticleHistoryRecorder::class)->record($article, $user, $approve ? 'published' : 'edited', $revision->title);
            });

            $this->articleRecord = $this->loadAuthorizedArticle($this->articleRecord->id);
            $this->syncEditorState();
            $this->reset('files');
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: ($approve ? 'อนุมัติบทความ' : 'บันทึกฉบับร่าง').'ไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            if ($field !== null) {
                $this->dispatch('dis-focus-validation', field: $field);
            }

            throw $exception;
        }

        $this->dispatch('dis-toast', type: 'success', message: $approve ? 'อนุมัติและเผยแพร่บทความสำเร็จ' : 'บันทึกฉบับร่างสำเร็จ');
    }

    public function addTag(?string $tagName = null): void
    {
        $manager = app(KeywordTagManager::class);
        $values = $manager->normalizedValues($tagName ?? $this->tagSearch);
        validator(['tagSearch' => $values['name']], ['tagSearch' => ['required', 'string', 'max:120']])->validate();
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);
        $canonicalName = $manager->canonicalName($values['name']);

        if (! collect($this->selectedTagNames)->contains(fn (string $name): bool => $manager->normalizedValues($name)['normalized_name'] === $values['normalized_name'])) {
            $this->selectedTagNames[] = $canonicalName;
        }

        $this->reset('tagSearch');
    }

    public function removeTag(string $tagName): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);
        $manager = app(KeywordTagManager::class);
        $normalizedName = $manager->normalizedValues($tagName)['normalized_name'];
        $this->selectedTagNames = array_values(array_filter(
            $this->selectedTagNames,
            fn (string $name): bool => $manager->normalizedValues($name)['normalized_name'] !== $normalizedName,
        ));
    }

    public function revokeAttachment(int $attachmentId): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user, 403);
        app(RedactionManager::class)->revokeAttachment($attachmentId, $user);
        $this->articleRecord = $this->loadAuthorizedArticle($this->articleRecord->id);
        $this->syncEditorState();
        $this->dispatch('dis-toast', type: 'success', message: 'นำไฟล์ออกจากการเข้าถึงสำเร็จ');
    }

    private function syncEditorState(): void
    {
        $this->revisionVersion = (int) $this->articleRecord->revision_version;
        $revision = auth()->user()->hasRole('dis')
            ? $this->articleRecord->latestRevision
            : $this->articleRecord->publishedRevision;
        $this->title = $revision?->title ?? '';
        $this->body = $revision?->body_markdown ?? '';
        $this->selectedTagNames = $revision?->keywordTags->pluck('name')->values()->all() ?? [];
        $this->selectedQuestionTypes = $revision?->questionTypeSelections->pluck('type')->values()->all() ?? [];
        $this->otherQuestionTypeDetail = (string) ($revision?->questionTypeSelections->firstWhere('type', QuestionTypeCatalog::OTHER)?->other_detail ?? '');
        $this->articleReferences = $revision?->references
            ->map(fn ($reference): array => [
                'citation' => $reference->citation,
                'url' => (string) ($reference->url ?? ''),
            ])->values()->all() ?? [];
    }

    private function loadAuthorizedArticle(int $articleId): Article
    {
        $user = auth()->user()?->fresh();
        $with = ['author', 'publishedRevision.author', 'publishedRevision.attachments', 'publishedRevision.references'];

        if ($user?->is_active && $user->hasRole('dis')) {
            $with = array_merge($with, [
                'revisions.author',
                'revisions.approver',
                'revisions.attachments',
                'revisions.keywordTags',
                'revisions.references',
                'revisions.questionTypeSelections',
                'latestRevision.author',
                'latestRevision.attachments',
                'latestRevision.keywordTags',
                'latestRevision.references',
                'latestRevision.questionTypeSelections',
                'publishedRevision.keywordTags',
                'publishedRevision.references',
                'publishedRevision.questionTypeSelections',
            ]);
        } else {
            $with[] = 'publishedRevision.keywordTags';
        }

        $article = Article::query()->with($with)->findOrFail($articleId);

        abort_unless(
            $user?->is_active
                && $article->redacted_at === null
                && in_array($article->status, ['draft', 'published'], true)
                && ($user->hasRole('dis') || ($article->status === 'published' && $article->published_revision_id !== null)),
            403,
        );

        return $article;
    }

    private function authorizeArticleEditor(?\App\Models\User $user): void
    {
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);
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
        $user = auth()->user()?->fresh();
        $isDisTeam = $user?->is_active && $user->hasRole('dis');
        $tagSuggestions = $isDisTeam && $this->articleRecord->redacted_at === null
            ? app(KeywordTagManager::class)->suggestions($this->tagSearch)
            : collect();

        return view('livewire.articles.show', [
            'article' => $this->articleRecord,
            'isDisTeam' => $isDisTeam,
            'tagSuggestions' => $tagSuggestions,
            'questionTypeOptions' => QuestionTypeCatalog::options(),
        ])->layout('components.layouts.auth');
    }
}
