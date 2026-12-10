@php
    $revision = $isDisTeam ? ($news->latestRevision ?? $news->publishedRevision) : $news->publishedRevision;
    $bodyHtml = $revision ? \Illuminate\Support\Str::markdown($revision->body_markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]) : '';
@endphp
<div class="dis-app-page dis-news-page" data-ui>
    <header class="dis-app-header">
        <div>
            <p class="dis-eyebrow">ข่าวประกาศ</p>
            <h1>{{ $revision?->title }}</h1>
            <p class="dis-lede">อัปเดตฉบับนี้ {{ $revision?->approved_at ? \App\Support\DateTimeDisplay::format($revision->approved_at) : \App\Support\DateTimeDisplay::format($revision?->updated_at) }}</p>
            <p class="dis-lede">โดย {{ $revision?->author?->display_name }} · {{ $news->first_published_at ? 'เผยแพร่ '.\App\Support\DateTimeDisplay::format($news->first_published_at) : 'ฉบับร่าง' }}</p>
        </div>
        <div class="dis-app-actions">
            @if ($isDisTeam && $news->status === 'draft')
                <span class="dis-status">ฉบับร่าง</span>
            @elseif ($news->status === 'published')
                <span class="dis-status">เผยแพร่แล้ว</span>
            @endif
            @if ($isDisTeam && $news->redacted_at === null)
                <button class="dis-secondary-button dis-button--danger" type="button" wire:click="deleteNews" wire:loading.attr="disabled" wire:target="deleteNews" wire:confirm="ยืนยันการลบข่าวประกาศนี้ รวมฉบับเก่าและไฟล์แนบทั้งหมด">
                    <x-heroicon-o-trash aria-hidden="true" />
                    <span>ลบข่าวประกาศนี้</span>
                </button>
            @endif
            <a class="dis-secondary-button" href="{{ route('news.index') }}">กลับรายการข่าว</a>
        </div>
    </header>

    @if ($revision)
        <article class="dis-news-detail">
            @if ($revision->coverAttachment)
                <img class="dis-news-detail__cover" src="{{ route('attachments.show', ['attachment' => $revision->coverAttachment->id]) }}" alt="ภาพปก {{ $revision->title }}" />
            @endif
            <div class="dis-news-detail__body dis-answer-body">{!! $bodyHtml !!}</div>
            @if ($revision->fileAttachments->isNotEmpty())
                <section class="dis-news-detail__files" aria-labelledby="news-files-heading">
                    <h2 id="news-files-heading">ไฟล์แนบ</h2>
                    <ul>
                        @foreach ($revision->fileAttachments as $attachment)
                            <li><a href="{{ route('attachments.show', ['attachment' => $attachment->id, 'download' => 1]) }}">{{ $attachment->original_name }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </article>
    @endif

    @if ($isDisTeam)
        <section class="dis-form-panel dis-news-form-shell" aria-labelledby="news-edit-heading">
            <div class="dis-detail-heading"><div><p class="dis-eyebrow">พื้นที่ทีม DIS</p><h2 id="news-edit-heading">{{ $news->published_revision_id ? 'แก้ไขและเผยแพร่ฉบับใหม่' : 'ตรวจและบันทึกร่าง' }}</h2></div><x-heroicon-o-pencil-square class="dis-section-icon" aria-hidden="true" /></div>
            <form wire:submit="saveDraft" class="dis-form dis-news-form">
                <label>หัวเรื่อง<input wire:model="title" type="text" maxlength="200" required /></label>
                @error('title') <span class="dis-error">{{ $message }}</span> @enderror
                @include('livewire.news.body-editor')
                @error('news') <span class="dis-error">{{ $message }}</span> @enderror
                <p class="dis-field-note">ภาพปกและไฟล์แนบที่บันทึกครั้งแรกจะแนบกับร่างนี้ และจะเปิดให้สมาชิกเมื่อเผยแพร่</p>
                <div class="dis-form-actions">
                    <button class="dis-secondary-button" type="submit" wire:loading.attr="disabled" wire:target="saveDraft"><x-heroicon-o-document-arrow-down aria-hidden="true" /> บันทึกการแก้ไขร่าง</button>
                    <button class="dis-primary-button" type="button" wire:click="publish" wire:loading.attr="disabled" wire:target="publish"><x-heroicon-o-paper-airplane aria-hidden="true" /> เผยแพร่ข่าวประกาศ</button>
                </div>
            </form>
        </section>
    @endif
</div>

@script
<script>
    const editorRoot = $wire.$el.querySelector('[data-quill-initial-html]');
    const editorSource = $wire.$el.querySelector('[data-news-body-source]');

    if (editorRoot && editorSource) {
        window.DisQuill.mount(editorRoot, editorSource);
    }
</script>
@endscript
