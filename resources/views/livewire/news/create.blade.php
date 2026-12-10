<div class="dis-app-page dis-workspace-page dis-news-page" data-ui>
    <header class="dis-app-header dis-workspace-header">
        <div>
            <p class="dis-eyebrow">ข่าวประกาศ / ข่าวใหม่</p>
            <h1>สร้างข่าวประกาศ</h1>
            <p class="dis-lede">บันทึกฉบับร่างไว้แก้ไข หรือยืนยันเผยแพร่ให้สมาชิกอ่าน</p>
        </div>
        <a class="dis-secondary-button" href="{{ route('news.index') }}">กลับรายการข่าว</a>
    </header>

    <section class="dis-form-panel dis-news-form-shell">
        <div class="dis-warning" role="note"><x-heroicon-o-shield-check aria-hidden="true" /><div><strong>ตรวจข้อมูลก่อนเผยแพร่</strong><span>อย่าใส่ข้อมูลผู้ป่วยหรือรายละเอียดเคสส่วนตัวในข่าวประกาศ</span></div></div>
        <form wire:submit="submit" class="dis-form dis-news-form">
            <label>หัวเรื่อง
                <input wire:model="title" data-validation-field="title" type="text" maxlength="200" required placeholder="เช่น ประกาศนำยาใหม่เข้าบัญชีโรงพยาบาล" />
                @error('title') <span class="dis-error">{{ $message }}</span> @enderror
            </label>
            @include('livewire.news.body-editor')
            <x-dis-file-picker model="cover" label="เลือกภาพปกข่าว" :files="$cover" :single="true" limits="จำเป็น: JPEG/PNG · 1200 × 675 px (16:9) · ไม่เกิน 2 MB" help="ระบบไม่ครอปหรือย่อภาพ" busy="_removeUpload,submit,publish" />
            <x-dis-file-picker model="files" label="แนบไฟล์ข่าว (ไม่บังคับ)" :files="$files" limits="PDF, JPEG หรือ PNG · ไม่เกิน 10 MB ต่อไฟล์ · สูงสุด 5 ไฟล์" help="ไฟล์แนบจะเปิดพร้อมฉบับข่าวที่เผยแพร่" busy="_removeUpload,submit,publish" />
            <div class="dis-form-actions">
                <button class="dis-secondary-button" type="submit" wire:loading.attr="disabled" wire:target="submit,publish,cover,files,_removeUpload"><x-heroicon-o-document-arrow-down aria-hidden="true" /> บันทึกฉบับร่าง</button>
                <button class="dis-primary-button" type="button" wire:click="publish" wire:confirm="ยืนยันว่าได้ตรวจสอบเนื้อหาและพร้อมเผยแพร่ให้สมาชิกอ่าน" wire:loading.attr="disabled" wire:target="submit,publish,cover,files,_removeUpload"><x-heroicon-o-paper-airplane aria-hidden="true" /> อนุมัติและเผยแพร่</button>
            </div>
        </form>
    </section>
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
