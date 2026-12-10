<div class="dis-app-page dis-workspace-page" data-ui wire:key="case-root">
    <header class="dis-app-header dis-workspace-header">
        <div class="dis-app-heading">
            <div class="dis-case-header-meta">
                <span class="dis-eyebrow">เคสปรึกษา #{{ $consultationCase->id }}</span>
                <span class="dis-status">{{ match ($consultationCase->status) { 'in_progress' => 'กำลังดำเนินการ', 'answered' => 'ตอบแล้ว', 'closed' => 'ปิดเคส', default => 'รอรับงาน' } }}</span>
            </div>
            <h1>{{ $consultationCase->subject }}</h1>
        <p class="dis-lede">ส่งเมื่อ {{ \App\Support\DateTimeDisplay::format($consultationCase->created_at) }} โดย {{ $consultationCase->requester->display_name }}</p>
        </div>
        <div class="dis-app-actions dis-case-actions">
            @if (auth()->user()->hasRole('dis') && $consultationCase->redacted_at === null && $consultationCase->status === 'pending' && $consultationCase->assignee_id === null)
                <button class="dis-primary-button dis-case-action" type="button" wire:click="accept" wire:loading.attr="disabled" wire:target="accept">
                    <x-heroicon-o-hand-raised aria-hidden="true" />
                    <span>รับงาน</span>
                </button>
            @endif
            @if ($consultationCase->redacted_at === null && $consultationCase->status !== 'closed' && (auth()->id() === $consultationCase->requester_id || auth()->user()->hasRole('dis')))
                <button class="dis-secondary-button dis-case-action dis-case-action--close dis-button--success" type="button" wire:click="closeCase" wire:loading.attr="disabled" wire:target="closeCase">
                    <x-heroicon-o-check-circle aria-hidden="true" />
                    <span>ปิดเคส</span>
                </button>
            @endif
            <a class="dis-secondary-button dis-case-action" href="{{ $this->casesIndexUrl() }}">
                <x-heroicon-o-arrow-left aria-hidden="true" />
                <span>ย้อนกลับ</span>
            </a>
              @if (auth()->user()->hasRole('dis') && $consultationCase->redacted_at === null)
                  <button class="dis-secondary-button dis-case-action dis-case-action--delete dis-button--danger" type="button" wire:click="deleteCase" wire:loading.attr="disabled" wire:target="deleteCase" wire:confirm="ยืนยันการลบคำถามนี้ ข้อมูลหัวเรื่อง คำถาม บริบท บทสนทนา คำตอบ ไฟล์ และประวัติการมอบหมายของเคสนี้จะถูกนำออกจากระบบและกู้กลับจากหน้าจอไม่ได้">
                      <x-heroicon-o-trash aria-hidden="true" />
                      <span>ลบคำถามนี้</span>
                </button>
            @endif
        </div>
    </header>

    @php
        $urgencyClass = $consultationCase->priority === 'urgent' ? 'is-urgent' : 'is-normal';
    @endphp
    <div class="dis-case-detail-grid dis-case-overview-grid dis-case-question-group">
        <div class="dis-case-question-column">
            <section class="dis-case-detail dis-question-panel">
                <div class="dis-detail-heading dis-urgency-heading {{ $urgencyClass }}">
                    <div class="dis-heading-title"><h2>คำถาม</h2><span class="dis-urgency-label">ระดับความเร่งด่วน: {{ $consultationCase->priority === 'urgent' ? 'เร่งด่วน' : 'ปกติ' }}</span></div>
                    <div class="dis-heading-tools">
                        <div class="dis-case-popover" data-dis-case-popover>
                            <button class="dis-case-popover-trigger" type="button" data-dis-case-popover-trigger aria-expanded="false" aria-controls="case-metadata-popover">
                                <x-heroicon-o-chat-bubble-left-right aria-hidden="true" />
                                <span class="dis-sr-only">ข้อมูลเคส</span>
                            </button>
                            <div class="dis-case-popover-panel" id="case-metadata-popover" data-dis-case-popover-panel hidden role="dialog" aria-label="ข้อมูลเคส">
                                <h3>ข้อมูลเคส</h3>
                                <dl>
                                    <div><dt>ระดับความเร่งด่วน</dt><dd>{{ $consultationCase->priority === 'urgent' ? 'เร่งด่วน' : 'ปกติ' }}</dd></div>
                                    <div><dt>ผู้ถาม</dt><dd>{{ $consultationCase->requester->display_name }}</dd></div>
                                    <div><dt>ผู้รับผิดชอบหลัก</dt><dd>{{ $consultationCase->assignee?->display_name ?: 'ยังไม่มี' }}</dd></div>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="dis-detail-copy">{!! nl2br(e($consultationCase->question)) !!}</p>
                @if ($consultationCase->context)
                    <h2>รายละเอียดเพิ่มเติม</h2>
                    <p class="dis-detail-copy">{!! nl2br(e($consultationCase->context)) !!}</p>
                @endif
            </section>
            <x-attachments :attachments="$consultationCase->attachments" :can-revoke="auth()->user()->hasRole('dis') && $consultationCase->redacted_at === null" />
        </div>
    </div>

    <section class="dis-case-detail dis-primary-answer dis-editor-section dis-case-answer-group">
        @php
            $approvedAnswer = $consultationCase->answerRevisions->first(fn ($revision) => $revision->approved_at !== null);
            $visibleAnswer = $approvedAnswer ?? (auth()->user()->hasRole('dis') ? $consultationCase->answerRevisions->first() : null);
        @endphp
        <div class="dis-detail-heading dis-urgency-heading {{ $urgencyClass }}"><div class="dis-heading-title"><h2>คำตอบหลัก</h2><span class="dis-urgency-label">ระดับความเร่งด่วน: {{ $consultationCase->priority === 'urgent' ? 'เร่งด่วน' : 'ปกติ' }}</span></div>@if ($visibleAnswer)<span class="dis-status">{{ $approvedAnswer ? 'ฉบับที่ '.$approvedAnswer->version : 'ฉบับร่าง' }}@if ($approvedAnswer && $consultationCase->answer_version > $approvedAnswer->version) · มีร่างใหม่ @elseif ($approvedAnswer && $approvedAnswer->version > 1) · แก้ไขแล้ว @endif</span>@endif</div>
        @if ($visibleAnswer)
            <div class="dis-answer-body">{!! \Illuminate\Support\Str::markdown($visibleAnswer->body_markdown, ['html_input' => 'strip']) !!}</div>
            <x-attachments :attachments="$visibleAnswer->attachments" :can-revoke="auth()->user()->hasRole('dis') && $consultationCase->redacted_at === null" />
                <p class="dis-answer-meta">โดย {{ $visibleAnswer->author->display_name }} · {{ \App\Support\DateTimeDisplay::format($visibleAnswer->created_at) }}@if ($visibleAnswer->approved_at === null) · ฉบับร่างยังไม่ส่งผู้ถาม @endif</p>
        @else
            <p class="dis-field-note">ยังไม่มีคำตอบหลักจากทีม DIS</p>
        @endif

        @if ($consultationCase->answerRevisions->isNotEmpty())
            <details class="dis-answer-history">
                <summary>ดูประวัติคำตอบ {{ $consultationCase->answerRevisions->count() }} ฉบับ</summary>
                @foreach ($consultationCase->answerRevisions as $revision)
                    @if (auth()->user()->hasRole('dis') && $consultationCase->redacted_at === null)
                        <button class="dis-link-button" type="button" wire:click="redactAnswer({{ $revision->id }})" wire:confirm="ยืนยันการปกปิดคำตอบฉบับนี้">ปกปิดคำตอบฉบับนี้</button>
                    @endif
                        <p>ฉบับที่ {{ $revision->version }} · {{ $revision->author->display_name }} · {{ \App\Support\DateTimeDisplay::format($revision->created_at) }}</p>
                @endforeach
            </details>
        @endif

        @if (auth()->user()->hasRole('dis') && $consultationCase->status !== 'closed' && $consultationCase->redacted_at === null)
            @php
                $editorHtml = \Illuminate\Support\Str::markdown($answer, ['html_input' => 'strip']);
                $editorHtml = str_replace(['<thead>', '</thead>', '<th', '</th>'], ['', '', '<td', '</td>'], $editorHtml);
            @endphp
            <form class="dis-form dis-answer-form" data-dis-save-form="case-draft" wire:submit="saveAnswerDraft">
                <label>ร่างคำตอบหลัก
                    <div class="dis-quill-shell" wire:ignore data-quill-initial-html="{{ base64_encode($editorHtml) }}" data-validation-field="answer" data-validation-target=".ql-editor">
                        <div data-quill-surface></div>
                    </div>
                    <textarea wire:model="answer" hidden aria-hidden="true" data-validation-field="answer"></textarea>
                </label>
                @error('answer')<p class="dis-error" data-error-for="answer">{{ $message }}</p>@enderror
                @error('case')<p class="dis-error">{{ $message }}</p>@enderror
                <section class="dis-answer-reference-editor" aria-labelledby="answer-reference-editor-heading">
                    <div class="dis-detail-heading">
                        <div>
                            <h3 id="answer-reference-editor-heading">แหล่งอ้างอิงของคำตอบ</h3>
                            <p class="dis-field-note">ข้อความอ้างอิงจำเป็น ส่วนลิงก์เป็นตัวเลือก และจะบันทึกไปกับฉบับนี้</p>
                        </div>
                        <x-heroicon-o-book-open class="dis-section-icon" aria-hidden="true" />
                    </div>
                    @forelse ($answerReferences as $index => $reference)
                        <div class="dis-reference-row" wire:key="answer-reference-{{ $index }}">
                            <label>
                                ข้อความอ้างอิง
                                <input wire:model.live.debounce.300ms="answerReferences.{{ $index }}.citation" data-validation-field="answerReferences.{{ $index }}.citation" type="text" maxlength="2000" required placeholder="เช่น Lexicomp. Vancomycin monograph. 2026." />
                            </label>
                            <label>
                                ลิงก์ (ไม่บังคับ)
                                <input wire:model.live.debounce.300ms="answerReferences.{{ $index }}.url" data-validation-field="answerReferences.{{ $index }}.url" type="url" maxlength="2048" placeholder="https://example.org/reference" inputmode="url" />
                            </label>
                            <button class="dis-link-button dis-reference-remove" type="button" wire:click="removeAnswerReference({{ $index }})">
                                <x-heroicon-o-trash aria-hidden="true" />
                                ลบรายการนี้
                            </button>
                            @error("answerReferences.{$index}.citation") <p class="dis-error">{{ $message }}</p> @enderror
                            @error("answerReferences.{$index}.url") <p class="dis-error">{{ $message }}</p> @enderror
                        </div>
                    @empty
                        <p class="dis-field-note">ยังไม่มีรายการอ้างอิง เพิ่มได้หลายรายการก่อนบันทึกคำตอบ</p>
                    @endforelse
                    @error('answerReferences') <p class="dis-error">{{ $message }}</p> @enderror
                    <button class="dis-secondary-button" type="button" wire:click="addAnswerReference">
                        <x-heroicon-o-plus aria-hidden="true" />
                        เพิ่มรายการอ้างอิง
                    </button>
                </section>
                <x-dis-file-picker model="answerFiles" label="แนบไฟล์คำตอบ" :files="$answerFiles" limits="PDF, JPEG หรือ PNG · ไม่เกิน 10 MB ต่อไฟล์ · สูงสุด 5 ไฟล์" busy="_removeUpload,saveAnswerDraft,approveAnswer" />
                <div class="dis-form-actions">
                    <button class="dis-secondary-button" type="submit" wire:loading.attr="disabled" wire:target="answerFiles,_removeUpload,saveAnswerDraft,approveAnswer">
                        <span>บันทึกฉบับร่าง</span>
                    </button>
                    <button class="dis-primary-button" type="button" wire:click="approveAnswer" wire:loading.attr="disabled" wire:target="answerFiles,_removeUpload,saveAnswerDraft,approveAnswer">
                        <span>อนุมัติและส่งคำตอบ</span>
                    </button>
                </div>
            </form>
        @endif
    </section>

    <section class="dis-case-detail dis-answer-references dis-case-reference-group" aria-labelledby="answer-references-heading">
        <div class="dis-detail-heading dis-urgency-heading {{ $urgencyClass }}">
            <div class="dis-heading-title">
                <h2 id="answer-references-heading">แหล่งอ้างอิง</h2>
                <span class="dis-urgency-label">ระดับความเร่งด่วน: {{ $consultationCase->priority === 'urgent' ? 'เร่งด่วน' : 'ปกติ' }}</span>
            </div>
            <x-heroicon-o-link class="dis-section-icon" aria-hidden="true" />
        </div>
        @if ($visibleAnswer?->references?->isNotEmpty())
            <ol>
                @foreach ($visibleAnswer->references as $reference)
                    <li>
                        <span>{{ $reference->citation }}</span>
                        @if ($reference->url)
                            <a href="{{ $reference->url }}" target="_blank" rel="noopener noreferrer">เปิดลิงก์อ้างอิง <span class="dis-sr-only">(เปิดแท็บใหม่)</span></a>
                        @endif
                    </li>
                @endforeach
            </ol>
        @else
            <p class="dis-field-note">ยังไม่มีรายการอ้างอิงสำหรับคำตอบนี้</p>
        @endif
    </section>

    @include('livewire.cases.partials.question-metadata')

    <section class="dis-case-detail dis-conversation">
        <h2>บทสนทนา</h2>
        @forelse ($consultationCase->messages as $message)
            <article class="dis-message">
                        <div><strong>{{ $message->sender->display_name }}</strong><time>{{ \App\Support\DateTimeDisplay::format($message->created_at) }}</time></div>
                <p>{!! nl2br(e($message->body)) !!}</p>
                <x-attachments :attachments="$message->attachments" :can-revoke="auth()->user()->hasRole('dis') && $consultationCase->redacted_at === null" />
                @if (auth()->user()->hasRole('dis') && $consultationCase->redacted_at === null)
                    <button class="dis-link-button" type="button" wire:click="redactMessage({{ $message->id }})" wire:confirm="ยืนยันการปกปิดข้อความนี้">ปกปิดข้อความนี้</button>
                @endif
            </article>
        @empty
            <p class="dis-field-note">ยังไม่มีข้อความต่อเนื่อง</p>
        @endforelse
        @if ($consultationCase->redacted_at !== null)
            <p class="dis-field-note">ข้อมูลเคสนี้ถูกปกปิดแล้ว จึงไม่สามารถส่งข้อความหรือเปิดไฟล์เดิมจากหน้านี้ได้</p>
        @else
        <form class="dis-form dis-message-form" wire:submit="sendMessage">
            <label>ส่งข้อความ
                <textarea wire:model="message" rows="4" maxlength="10000" required data-validation-field="message"></textarea>
            </label>
            <x-dis-file-picker model="messageFiles" label="แนบไฟล์ข้อความ" :files="$messageFiles" limits="PDF, JPEG หรือ PNG · ไม่เกิน 10 MB ต่อไฟล์ · สูงสุด 5 ไฟล์" help="ผู้ถามและทีม DIS จะเห็นไฟล์ตามสิทธิ์ของเคส" busy="_removeUpload,sendMessage" />
            @error('message')<p class="dis-error">{{ $message }}</p>@enderror
            @error('case')<p class="dis-error">{{ $message }}</p>@enderror
            <div class="dis-form-actions"><button class="dis-primary-button" type="submit" wire:loading.attr="disabled" wire:target="messageFiles,_removeUpload,sendMessage">ส่งข้อความ</button></div>
        </form>
        @endif
    </section>
</div>

@script
<script>
    const quillRoot = $wire.$el.querySelector('[data-quill-initial-html]');
    const quillSource = $wire.$el.querySelector('textarea[wire\\:model="answer"]');

    if (quillRoot && quillSource) {
        window.DisQuill.mount(quillRoot, quillSource);
    }
</script>
@endscript
