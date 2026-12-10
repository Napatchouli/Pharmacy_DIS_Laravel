<?php

namespace App\Livewire\Cases;

use App\Models\ConsultationCase;
use App\Models\CaseAssignmentEvent;
use App\Models\CaseAnswerRevision;
use App\Services\AttachmentManager;
use App\Services\CaseNotificationManager;
use App\Services\CaseAnswerHistoryRecorder;
use App\Services\CaseDeletionManager;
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

    public ConsultationCase $consultationCase;

    public string $message = '';

    public string $answer = '';

    public int $answerVersion = 0;

    public array $messageFiles = [];

    public array $answerFiles = [];

    public array $answerReferences = [];

    public string $tagSearch = '';

    public array $selectedQuestionTypes = [];

    public string $otherQuestionTypeDetail = '';

    public string $returnSearch = '';

    public string $returnStatus = 'all';

    public string $returnQuestionTypeFilter = 'all';

    public string $returnView = '';

    public bool $returnToCaseList = false;

    public function mount(int $case): void
    {
        $this->captureCaseListReturn();
        $this->consultationCase = $this->loadAuthorizedCase($case);
        $this->syncAnswerState();
        $this->syncQuestionTypeState();
    }

    public function casesIndexUrl(): string
    {
        $query = [];

        if ($this->returnToCaseList) {
            if ($this->returnSearch !== '') {
                $query['search'] = $this->returnSearch;
            }

            if ($this->returnStatus !== 'all') {
                $query['status'] = $this->returnStatus;
            }

            if ($this->returnQuestionTypeFilter !== 'all') {
                $query['question_type'] = $this->returnQuestionTypeFilter;
            }

            if (in_array($this->returnView, ['kanban', 'table'], true)) {
                $query['view'] = $this->returnView;
            }
        }

        return route('cases.index', $query);
    }

    public function accept(): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);

        try {
            DB::transaction(function () use ($user): void {
                $case = ConsultationCase::query()->lockForUpdate()->findOrFail($this->consultationCase->id);

                if ($case->redacted_at !== null) {
                    throw ValidationException::withMessages(['case' => 'เคสนี้ถูกปกปิดแล้ว ไม่สามารถรับงานต่อได้']);
                }

                if ($case->status !== 'pending' || $case->assignee_id !== null) {
                    throw ValidationException::withMessages(['case' => 'เคสนี้ถูกรับงานไปแล้ว กรุณาโหลดสถานะล่าสุด']);
                }

                $case->update(['assignee_id' => $user->id, 'status' => 'in_progress']);
                CaseAssignmentEvent::create([
                    'consultation_case_id' => $case->id,
                    'actor_id' => $user->id,
                    'assignee_id' => $user->id,
                    'event' => 'accepted',
                ]);
                app(CaseNotificationManager::class)->assignment($case, $user);
            });
        } catch (ValidationException $exception) {
            $this->dispatch('dis-toast', type: 'error', message: 'รับงานเคสไม่สำเร็จ กรุณาโหลดสถานะล่าสุด');

            throw $exception;
        }

        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->dispatch('dis-toast', type: 'success', message: 'รับงานเคสสำเร็จ');
    }

    public function sendMessage(): void
    {
        try {
            $this->validate([
                'message' => ['required', 'string', 'max:10000'],
                ...(new AttachmentManager())->rules('messageFiles'),
            ]);
            $files = $this->messageFiles;
            $user = auth()->user()?->fresh();
            abort_unless($user?->is_active && ($user->id === $this->consultationCase->requester_id || $user->hasRole('dis')), 403);

            DB::transaction(function () use ($user, $files): void {
                $case = ConsultationCase::query()->lockForUpdate()->findOrFail($this->consultationCase->id);
                abort_unless($case->requester_id === $user->id || $user->hasRole('dis'), 403);

                if ($case->redacted_at !== null) {
                    throw ValidationException::withMessages(['case' => 'เคสนี้ถูกปกปิดแล้ว ไม่สามารถส่งข้อมูลเพิ่มได้']);
                }

                if ($case->status === 'closed') {
                    if ($case->requester_id === $user->id) {
                        $case->status = 'in_progress';
                        CaseAssignmentEvent::create([
                            'consultation_case_id' => $case->id,
                            'actor_id' => $user->id,
                            'assignee_id' => $case->assignee_id,
                            'event' => 'reopened',
                        ]);
                    } else {
                        throw ValidationException::withMessages(['case' => 'เคสนี้ปิดแล้ว ผู้ถามต้องส่งข้อความเพื่อเปิดกลับ']);
                    }
                }

                if ($user->hasRole('dis') && $case->assignee_id === null) {
                    $case->assignee_id = $user->id;
                    CaseAssignmentEvent::create([
                        'consultation_case_id' => $case->id,
                        'actor_id' => $user->id,
                        'assignee_id' => $user->id,
                        'event' => 'accepted',
                    ]);
                    app(CaseNotificationManager::class)->assignment($case, $user);
                }

                $case->save();
                $message = $case->messages()->create(['sender_id' => $user->id, 'body' => $this->message]);
                app(AttachmentManager::class)->store($message, $files, $user);
            });
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: 'ส่งข้อความไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            if ($field !== null) {
                $this->dispatch('dis-focus-validation', field: $field);
            }

            throw $exception;
        }

        $this->reset('message', 'messageFiles');
        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->syncAnswerState();
        $this->dispatch('dis-toast', type: 'success', message: 'ส่งข้อความสำเร็จ');
    }

    public function saveAnswerDraft(): void
    {
        $this->saveAnswer(false);
    }

    public function approveAnswer(): void
    {
        $this->saveAnswer(true);
    }

    public function addAnswerReference(): void
    {
        $user = auth()->user()?->fresh();
        $this->authorizeAnswerEditor($user);

        $this->answerReferences[] = ['citation' => '', 'url' => ''];
    }

    public function removeAnswerReference(int $index): void
    {
        $user = auth()->user()?->fresh();
        $this->authorizeAnswerEditor($user);

        if (array_key_exists($index, $this->answerReferences)) {
            unset($this->answerReferences[$index]);
            $this->answerReferences = array_values($this->answerReferences);
        }
    }

    public function closeCase(): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && ($user->id === $this->consultationCase->requester_id || $user->hasRole('dis')), 403);

        try {
            DB::transaction(function () use ($user): void {
                $case = ConsultationCase::query()->lockForUpdate()->findOrFail($this->consultationCase->id);
                abort_unless($case->requester_id === $user->id || $user->hasRole('dis'), 403);

                if ($case->redacted_at !== null) {
                    throw ValidationException::withMessages(['case' => 'เคสนี้ถูกปกปิดแล้ว ไม่สามารถปิดเคสซ้ำได้']);
                }

                if ($case->status === 'closed') {
                    throw ValidationException::withMessages(['case' => 'เคสนี้ปิดแล้ว']);
                }

                $case->update(['status' => 'closed']);
                CaseAssignmentEvent::create([
                    'consultation_case_id' => $case->id,
                    'actor_id' => $user->id,
                    'assignee_id' => $case->assignee_id,
                    'event' => 'closed',
                ]);
            });
        } catch (ValidationException $exception) {
            $this->dispatch('dis-toast', type: 'error', message: 'ปิดเคสไม่สำเร็จ กรุณาตรวจสอบสถานะล่าสุด');

            throw $exception;
        }

        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->syncAnswerState();
        $this->dispatch('dis-toast', type: 'success', message: 'ปิดเคสสำเร็จ');
    }

    public function addTag(?string $tagName = null): void
    {
        try {
            $tagName = $tagName ?? $this->tagSearch;
            $values = app(KeywordTagManager::class)->normalizedValues($tagName);
            validator($values, ['name' => ['required', 'string', 'max:120']])->validate();

            $user = auth()->user()?->fresh();
            $this->authorizeTagEditor($user);

            DB::transaction(function () use ($user, $values): void {
                $case = ConsultationCase::query()->lockForUpdate()->findOrFail($this->consultationCase->id);

                if ($case->redacted_at !== null) {
                    throw ValidationException::withMessages(['case' => 'เคสนี้ถูกปกปิดแล้ว ไม่สามารถจัดแท็กได้']);
                }

                $tag = app(KeywordTagManager::class)->firstOrCreate($values['name']);
                $case->keywordTags()->syncWithoutDetaching([$tag->id]);
            });
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors()) === 'name' ? 'tagSearch' : array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: 'เพิ่มแท็กไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            if ($field !== null) {
                $this->dispatch('dis-focus-validation', field: $field);
            }

            throw $exception;
        }

        $this->reset('tagSearch');
        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->dispatch('dis-toast', type: 'success', message: 'เพิ่มแท็กสำเร็จ');
    }

    public function removeTag(int $tagId): void
    {
        try {
            $user = auth()->user()?->fresh();
            $this->authorizeTagEditor($user);

            DB::transaction(function () use ($user, $tagId): void {
                $case = ConsultationCase::query()->lockForUpdate()->findOrFail($this->consultationCase->id);

                if ($case->redacted_at !== null) {
                    throw ValidationException::withMessages(['case' => 'เคสนี้ถูกปกปิดแล้ว ไม่สามารถจัดแท็กได้']);
                }

                $case->keywordTags()->detach($tagId);
            });
        } catch (ValidationException $exception) {
            $this->dispatch('dis-toast', type: 'error', message: 'ถอดแท็กไม่สำเร็จ กรุณาลองใหม่');

            throw $exception;
        }

        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->dispatch('dis-toast', type: 'success', message: 'ถอดแท็กสำเร็จ');
    }

    public function saveQuestionTypes(): void
    {
        $user = auth()->user()?->fresh();
        $this->authorizeQuestionTypeEditor($user);

        try {
            $this->validate([
                'selectedQuestionTypes' => ['array', 'max:20'],
                'selectedQuestionTypes.*' => ['string', Rule::in(QuestionTypeCatalog::values())],
                'otherQuestionTypeDetail' => ['nullable', 'string', 'max:1000'],
            ]);

            $selected = array_values(array_unique($this->selectedQuestionTypes));
            $otherDetail = trim($this->otherQuestionTypeDetail);

            if (in_array(QuestionTypeCatalog::OTHER, $selected, true) && $otherDetail === '') {
                throw ValidationException::withMessages([
                    'otherQuestionTypeDetail' => 'กรุณาระบุรายละเอียดเมื่อเลือกประเภทอื่นๆ',
                ]);
            }

            DB::transaction(function () use ($selected, $otherDetail): void {
                $case = ConsultationCase::query()->lockForUpdate()->findOrFail($this->consultationCase->id);

                if ($case->redacted_at !== null) {
                    throw ValidationException::withMessages(['case' => 'เคสนี้ถูกปกปิดแล้ว ไม่สามารถจัดประเภทคำถามได้']);
                }

                $case->questionTypeSelections()->delete();

                foreach ($selected as $type) {
                    $case->questionTypeSelections()->create([
                        'type' => $type,
                        'other_detail' => $type === QuestionTypeCatalog::OTHER ? $otherDetail : null,
                    ]);
                }
            });
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: 'บันทึกประเภทคำถามไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            $this->dispatch('dis-focus-validation', field: $field);

            throw $exception;
        }

        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->syncQuestionTypeState();
        $this->dispatch('dis-toast', type: 'success', message: 'บันทึกประเภทคำถามสำเร็จ');
    }

    private function saveAnswer(bool $approve): void
    {
        try {
            $this->normalizeAnswerReferences();
            $this->validate([
                'answer' => ['required', 'string', 'max:30000'],
                'answerReferences' => ['array', 'max:50'],
                'answerReferences.*.citation' => ['required', 'string', 'max:2000'],
                'answerReferences.*.url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
                ...(new AttachmentManager())->rules('answerFiles'),
            ]);
            $files = $this->answerFiles;
            $references = $this->answerReferences;

            $user = auth()->user()?->fresh();
            abort_unless($user?->is_active && $user->hasRole('dis'), 403);

            DB::transaction(function () use ($user, $approve, $files, $references): void {
                $case = ConsultationCase::query()->lockForUpdate()->findOrFail($this->consultationCase->id);
                abort_unless($case->requester_id === $user->id || $user->hasRole('dis'), 403);

                if ($case->redacted_at !== null) {
                    throw ValidationException::withMessages(['case' => 'เคสนี้ถูกปกปิดแล้ว ไม่สามารถบันทึกคำตอบได้']);
                }

                if ($case->status === 'closed') {
                    throw ValidationException::withMessages(['case' => 'เคสนี้ปิดแล้ว ไม่สามารถแก้คำตอบได้']);
                }

                if ((int) $case->answer_version !== $this->answerVersion) {
                    throw ValidationException::withMessages(['answer' => 'มีฉบับคำตอบใหม่กว่า กรุณาโหลดฉบับล่าสุดก่อนบันทึก']);
                }

                $version = $case->answer_version + 1;
                $revision = CaseAnswerRevision::create([
                    'consultation_case_id' => $case->id,
                    'author_id' => $user->id,
                    'version' => $version,
                    'body_markdown' => $this->answer,
                    'approved_at' => $approve ? now() : null,
                ]);
                foreach ($references as $position => $reference) {
                    $revision->references()->create([
                        'citation' => $reference['citation'],
                        'url' => $reference['url'] !== '' ? $reference['url'] : null,
                        'position' => $position,
                    ]);
                }
                app(AttachmentManager::class)->store($revision, $files, $user);

                if ($case->status === 'pending' || (! $approve && $case->status === 'answered')) {
                    $case->status = 'in_progress';
                }

                if ($case->assignee_id === null) {
                    $case->assignee_id = $user->id;
                    CaseAssignmentEvent::create([
                        'consultation_case_id' => $case->id,
                        'actor_id' => $user->id,
                        'assignee_id' => $user->id,
                        'event' => 'accepted',
                    ]);
                    app(CaseNotificationManager::class)->assignment($case, $user);
                }

                if ($approve) {
                    $case->status = 'answered';
                    app(CaseNotificationManager::class)->answer($case);
                }

                $case->answer_version = $version;
                $case->save();
                if ($approve) {
                    app(CaseAnswerHistoryRecorder::class)->recordApproval($case, $revision, $user);
                }
            });
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: ($approve ? 'อนุมัติคำตอบ' : 'บันทึกฉบับร่าง').'ไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            $this->dispatch('dis-focus-validation', field: $field);

            throw $exception;
        }

        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->syncAnswerState();
        $this->reset('answerFiles');
        $this->dispatch('dis-toast', type: 'success', message: $approve ? 'อนุมัติและส่งคำตอบสำเร็จ' : 'บันทึกฉบับร่างสำเร็จ');
    }

    public function redactCase(): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user, 403);
        app(RedactionManager::class)->redactCase($this->consultationCase->id, $user);
        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->syncAnswerState();
        $this->syncQuestionTypeState();
        $this->dispatch('dis-toast', type: 'success', message: 'ปกปิดข้อมูลเคสสำเร็จ');
    }

    public function deleteCase(): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);

        app(CaseDeletionManager::class)->delete($this->consultationCase->id, $user);

        session()->flash('dis_toast', [
            'type' => 'success',
            'message' => 'ลบคำถามนี้สำเร็จ',
        ]);

        $this->redirect($this->casesIndexUrl());
    }

    public function redactMessage(int $messageId): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user, 403);
        app(RedactionManager::class)->redactMessage($messageId, $user);
        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->syncAnswerState();
        $this->dispatch('dis-toast', type: 'success', message: 'ปกปิดข้อความสำเร็จ');
    }

    public function redactAnswer(int $revisionId): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user, 403);
        app(RedactionManager::class)->redactAnswer($revisionId, $user);
        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->syncAnswerState();
        $this->dispatch('dis-toast', type: 'success', message: 'ปกปิดคำตอบสำเร็จ');
    }

    public function revokeAttachment(int $attachmentId): void
    {
        $user = auth()->user()?->fresh();
        abort_unless($user, 403);
        app(RedactionManager::class)->revokeAttachment($attachmentId, $user);
        $this->consultationCase = $this->loadAuthorizedCase($this->consultationCase->id);
        $this->syncAnswerState();
        $this->dispatch('dis-toast', type: 'success', message: 'นำไฟล์ออกจากการเข้าถึงสำเร็จ');
    }

    private function syncAnswerState(): void
    {
        $this->answerVersion = (int) $this->consultationCase->answer_version;
        $latestApproved = $this->consultationCase->answerRevisions->first(fn ($revision) => $revision->approved_at !== null);
        $user = auth()->user()?->fresh();
        $isDisTeam = $user?->is_active && $user->hasRole('dis');
        $visibleAnswer = $isDisTeam ? $this->consultationCase->answerRevisions->first() : $latestApproved;
        $this->answer = $isDisTeam
            ? ($this->consultationCase->answerRevisions->first()?->body_markdown ?? '')
            : ($latestApproved?->body_markdown ?? '');
        $this->answerReferences = $visibleAnswer?->references
            ->map(fn ($reference): array => [
                'citation' => $reference->citation,
                'url' => (string) ($reference->url ?? ''),
            ])->values()->all() ?? [];
    }

    private function normalizeAnswerReferences(): void
    {
        if (! is_array($this->answerReferences)) {
            $this->answerReferences = [];

            return;
        }

        $this->answerReferences = array_values(array_map(
            fn ($reference): array => is_array($reference) ? [
                'citation' => trim((string) ($reference['citation'] ?? '')),
                'url' => trim((string) ($reference['url'] ?? '')),
            ] : ['citation' => '', 'url' => ''],
            $this->answerReferences,
        ));
    }

    private function syncQuestionTypeState(): void
    {
        $user = auth()->user()?->fresh();

        if (! $user?->is_active || ! $user->hasRole('dis')) {
            $this->selectedQuestionTypes = [];
            $this->otherQuestionTypeDetail = '';

            return;
        }

        $selections = $this->consultationCase->questionTypeSelections;
        $this->selectedQuestionTypes = $selections->pluck('type')->values()->all();
        $this->otherQuestionTypeDetail = (string) ($selections->firstWhere('type', QuestionTypeCatalog::OTHER)?->other_detail ?? '');
    }

    private function captureCaseListReturn(): void
    {
        if (request()->query('from') !== 'cases') {
            return;
        }

        $this->returnToCaseList = true;

        $search = request()->query('search');
        if (is_string($search)) {
            $this->returnSearch = mb_substr(trim($search), 0, 200);
        }

        $status = request()->query('status');
        if (is_string($status) && in_array($status, ['all', 'pending', 'in_progress', 'answered', 'closed'], true)) {
            $this->returnStatus = $status;
        }

        $questionTypeFilter = request()->query('question_type');
        if (is_string($questionTypeFilter) && QuestionTypeCatalog::isValid($questionTypeFilter)) {
            $this->returnQuestionTypeFilter = $questionTypeFilter;
        }

        $view = request()->query('view');
        if (is_string($view) && in_array($view, ['kanban', 'table'], true)) {
            $this->returnView = $view;
        }
    }

    private function loadAuthorizedCase(int $caseId): ConsultationCase
    {
        $user = auth()->user()?->fresh();
        $consultationCase = ConsultationCase::query()
            ->with([
                'requester',
                'assignee',
                'attachments',
                'messages.sender',
                'messages.attachments',
                'assignmentEvents.actor',
                'assignmentEvents.assignee',
                'answerRevisions' => function ($query) use ($user): void {
                    $query->with(['author', 'attachments', 'references']);

                    if (! $user?->is_active || ! $user->hasRole('dis')) {
                        $query->whereNotNull('approved_at');
                    }
                },
                ...($user?->is_active && $user->hasRole('dis') ? ['keywordTags', 'questionTypeSelections'] : []),
            ])
            ->findOrFail($caseId);

        abort_if($consultationCase->status === 'deleted', 404);

        abort_unless(
            $user?->is_active
                && $consultationCase->redacted_at === null
                && ($consultationCase->requester_id === $user->id || $user->hasRole('dis')),
            403,
        );

        return $consultationCase;
    }

    private function authorizeTagEditor(?\App\Models\User $user): void
    {
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);
    }

    private function authorizeQuestionTypeEditor(?\App\Models\User $user): void
    {
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);
    }

    private function authorizeAnswerEditor(?\App\Models\User $user): void
    {
        abort_unless($user?->is_active && $user->hasRole('dis'), 403);
    }

    public function render()
    {
        $user = auth()->user()?->fresh();
        $isDisTeam = $user?->is_active && $user->hasRole('dis');
        $tagSuggestions = collect();

        if ($isDisTeam && $this->consultationCase->redacted_at === null) {
            $tagSuggestions = app(KeywordTagManager::class)->suggestions(
                $this->tagSearch,
                $this->consultationCase->keywordTags->modelKeys(),
            );
        }

        return view('livewire.cases.show', [
            'isDisTeam' => $isDisTeam,
            'tagSuggestions' => $tagSuggestions,
            'questionTypeOptions' => QuestionTypeCatalog::options(),
        ])->layout('components.layouts.auth');
    }
}
