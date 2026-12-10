<?php

namespace App\Livewire\Cases;

use App\Models\ConsultationCase;
use App\Services\AttachmentManager;
use App\Services\CaseNotificationManager;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads;

    public string $subject = '';

    public string $question = '';

    public string $context = '';

    public string $priority = 'normal';

    public array $files = [];

    public function submit(): void
    {
        try {
            $data = $this->validate([
                'subject' => ['required', 'string', 'max:160'],
                'question' => ['required', 'string', 'max:10000'],
                'context' => ['nullable', 'string', 'max:10000'],
                'priority' => ['required', 'in:normal,urgent'],
                ...(new AttachmentManager())->rules(),
            ]);
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $this->dispatch('dis-toast', type: 'error', message: 'ส่งเคสไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่แจ้ง');
            if ($field !== null) {
                $this->dispatch('dis-focus-validation', field: $field);
            }

            throw $exception;
        }

        $files = $this->files;
        unset($data['files']);

        $case = ConsultationCase::create([
            ...$data,
            'requester_id' => auth()->id(),
            'status' => 'pending',
        ]);

        app(AttachmentManager::class)->store($case, $files, auth()->user()->fresh());
        app(CaseNotificationManager::class)->newQuestion($case);
        $this->reset('files');

        session()->flash('dis_toast', [
            'type' => 'success',
            'message' => 'ส่งเคสสำเร็จ กำลังเปิดรายละเอียดเคส',
        ]);
        $this->redirectRoute('cases.show', ['case' => $case->id]);
    }

    public function render()
    {
        return view('livewire.cases.create')->layout('components.layouts.auth');
    }
}
