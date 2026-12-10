<div class="dis-news-editor">
    <span id="news-body-label">เนื้อหา</span>
    @php($editorHtml = \Illuminate\Support\Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]))
    <div class="dis-quill-shell" wire:ignore data-quill-initial-html="{{ base64_encode($editorHtml) }}"
        data-quill-placeholder="เขียนรายละเอียดประกาศที่สมาชิกต้องทราบ" data-quill-labelledby="news-body-label"
        data-validation-field="body" data-validation-target=".ql-editor">
        <div data-quill-surface></div>
    </div>
    <textarea wire:model="body" data-news-body-source hidden aria-hidden="true"></textarea>
    @error('body') <span class="dis-error">{{ $message }}</span> @enderror
</div>
