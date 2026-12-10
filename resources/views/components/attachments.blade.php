@props(['attachments', 'canRevoke' => false, 'revokeMethod' => 'revokeAttachment'])

@if ($attachments->isNotEmpty())
    <div class="dis-attachments" data-ui>
        <h3>ไฟล์แนบ</h3>
        <div class="dis-attachment-list">
            @foreach ($attachments as $attachment)
                <article class="dis-attachment">
                    @if ($attachment->isImage())
                        <img src="{{ route('attachments.show', ['attachment' => $attachment->id]) }}" alt="ภาพแนบ: {{ $attachment->original_name }}" loading="lazy" />
                    @endif
                    <div>
                        <strong>{{ $attachment->original_name }}</strong>
                        <span>{{ number_format($attachment->size / 1024, 1) }} KB · {{ $attachment->mime_type }}</span>
                        <a href="{{ route('attachments.show', ['attachment' => $attachment->id, 'download' => 1]) }}">ดาวน์โหลดไฟล์</a>
                        @if ($canRevoke)
                            <button class="dis-link-button" type="button" wire:click="{{ $revokeMethod }}({{ $attachment->id }})" wire:confirm="ยืนยันการนำไฟล์นี้ออกจากการเข้าถึง">นำไฟล์ออกจากการเข้าถึง</button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
@endif
