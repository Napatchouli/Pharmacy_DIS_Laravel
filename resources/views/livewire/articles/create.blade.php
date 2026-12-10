<div class="dis-app-page dis-workspace-page" data-ui>
    <header class="dis-app-header dis-workspace-header">
        <div>
            <p class="dis-eyebrow">คลังความรู้ / บทความใหม่</p>
            <h1>เขียนบทความ</h1>
            <p class="dis-lede">จัดรูปแบบเนื้อหาและตรวจข้อมูลส่วนบุคคลก่อนอนุมัติเผยแพร่</p>
        </div>
        <a class="dis-secondary-button" href="{{ route('articles.index') }}">กลับคลังความรู้</a>
    </header>

    <section class="dis-form-panel dis-article-create-shell">
        <div class="dis-warning" role="note"><x-heroicon-o-shield-check aria-hidden="true" /><div><strong>ตรวจข้อมูลก่อนเผยแพร่</strong><span>บทความต้องแยกจากข้อมูลระบุตัวผู้ป่วยและรายละเอียดเคสส่วนตัว</span></div></div>
        <form wire:submit="submit" class="dis-form dis-article-form" data-dis-save-form="article-draft">
            <div class="dis-article-create-grid">
                <div class="dis-article-main-column">
                    <div class="dis-section-intro">
                        <p class="dis-eyebrow">เนื้อหาหลัก</p>
                        <h2>บทความฉบับร่าง</h2>
                        <p class="dis-field-note">เขียนเนื้อหาให้ทีมและสมาชิกอ่านต่อได้ง่าย</p>
                    </div>
                    <label>หัวข้อ
                        <input wire:model="title" data-validation-field="title" type="text" maxlength="200" required placeholder="เช่น แนวทางการใช้ vancomycin ในผู้ป่วยไตเสื่อม" />
                @error('title') <span class="dis-error">{{ $message }}</span> @enderror
                    </label>
                    <label>เนื้อหา
                @php
                    $editorHtml = \Illuminate\Support\Str::markdown($body, ['html_input' => 'strip']);
                    $editorHtml = str_replace(['<thead>', '</thead>', '<th', '</th>'], ['', '', '<td', '</td>'], $editorHtml);
                @endphp
                        <div class="dis-quill-shell" wire:ignore data-quill-initial-html="{{ base64_encode($editorHtml) }}" data-validation-field="body" data-validation-target=".ql-editor"><div data-quill-surface></div></div>
                        <textarea wire:model="body" hidden aria-hidden="true" data-validation-field="body"></textarea>
                @error('body') <span class="dis-error">{{ $message }}</span> @enderror
                    </label>
                </div>

                <aside class="dis-article-support-column" aria-label="ข้อมูลประกอบบทความ">
                    <section class="dis-editor-section dis-keyword-tags" aria-labelledby="article-tags-heading">
                        <div class="dis-detail-heading">
                            <div>
                                <p class="dis-eyebrow">จัดหมวดหมู่</p>
                                <h2 id="article-tags-heading">Keyword tags</h2>
                            </div>
                            <x-heroicon-o-tag class="dis-section-icon" aria-hidden="true" />
                        </div>
                        <p class="dis-field-note">พิมพ์แล้วกด Enter หรือ comma เพื่อเพิ่ม แท็กจะเปิดให้สมาชิกเห็นเมื่อฉบับนี้เผยแพร่</p>
                        <div class="dis-tags-input" role="group" aria-label="Keyword tags">
                            <div class="dis-tag-list" aria-live="polite">
                    @forelse ($selectedTagNames as $tagName)
                        <span class="dis-tag">
                            <span>{{ $tagName }}</span>
                            <button type="button" wire:click="removeTag(@js($tagName))" aria-label="ถอดแท็ก {{ $tagName }}">
                                <x-heroicon-o-x-mark aria-hidden="true" />
                            </button>
                        </span>
                    @empty
                        <span class="dis-field-note">ยังไม่มีแท็ก</span>
                    @endforelse
                            </div>
                            <input wire:model.live.debounce.250ms="tagSearch" data-dis-tag-input data-validation-field="tagSearch" type="text" maxlength="120" autocomplete="off" placeholder="เพิ่มแท็ก เช่น vancomycin" aria-label="เพิ่มแท็กหรือสร้างชื่อใหม่" />
                        </div>
                        <div class="dis-tag-input-footer">
                            <span class="dis-field-note">Enter หรือ comma เพื่อเพิ่มแท็ก</span>
                            <button class="dis-secondary-button" type="button" wire:click="addTag" wire:loading.attr="disabled" wire:target="addTag">เพิ่มแท็ก</button>
                        </div>
                @if ($tagSearch !== '' && $tagSuggestions->isNotEmpty())
                    <div class="dis-tag-suggestions" role="listbox" aria-label="แท็กที่มีอยู่">
                        @foreach ($tagSuggestions as $suggestion)
                            <button type="button" role="option" wire:click="addTag(@js($suggestion->name))">
                                <x-heroicon-o-tag aria-hidden="true" />
                                <span>{{ $suggestion->name }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
                @error('tagSearch') <p class="dis-error">{{ $message }}</p> @enderror
                    </section>
                    @include('livewire.articles.partials.question-types', ['headingId' => 'article-question-types-heading'])
                    <section class="dis-answer-reference-editor dis-article-reference-editor dis-editor-section" aria-labelledby="article-reference-editor-heading">
                <div class="dis-detail-heading">
                    <div>
                        <h2 id="article-reference-editor-heading">แหล่งอ้างอิงบทความ</h2>
                        <p class="dis-field-note">ข้อความอ้างอิงจำเป็น ส่วนลิงก์เป็นตัวเลือก และจะบันทึกไปกับฉบับนี้</p>
                    </div>
                    <x-heroicon-o-book-open class="dis-section-icon" aria-hidden="true" />
                </div>
                @forelse ($articleReferences as $index => $reference)
                    <div class="dis-reference-row" wire:key="article-reference-{{ $index }}">
                        <label>
                            ข้อความอ้างอิง
                            <input wire:model.live.debounce.300ms="articleReferences.{{ $index }}.citation" data-validation-field="articleReferences.{{ $index }}.citation" type="text" maxlength="2000" required placeholder="เช่น Lexicomp. Vancomycin monograph. 2026." />
                        </label>
                        <label>
                            ลิงก์ (ไม่บังคับ)
                            <input wire:model.live.debounce.300ms="articleReferences.{{ $index }}.url" data-validation-field="articleReferences.{{ $index }}.url" type="url" maxlength="2048" placeholder="https://example.org/reference" inputmode="url" />
                        </label>
                        <button class="dis-link-button dis-reference-remove" type="button" wire:click="removeArticleReference({{ $index }})">
                            <x-heroicon-o-trash aria-hidden="true" />
                            ลบรายการนี้
                        </button>
                        @error("articleReferences.{$index}.citation") <p class="dis-error">{{ $message }}</p> @enderror
                        @error("articleReferences.{$index}.url") <p class="dis-error">{{ $message }}</p> @enderror
                    </div>
                @empty
                    <p class="dis-field-note">ยังไม่มีรายการอ้างอิง เพิ่มได้หลายรายการก่อนบันทึกบทความ</p>
                @endforelse
                @error('articleReferences') <p class="dis-error">{{ $message }}</p> @enderror
                <button class="dis-secondary-button" type="button" wire:click="addArticleReference">
                    <x-heroicon-o-plus aria-hidden="true" />
                    เพิ่มรายการอ้างอิง
                </button>
                    </section>
                    <section class="dis-editor-section dis-file-section" aria-labelledby="article-files-heading">
                        <div class="dis-detail-heading">
                            <div><p class="dis-eyebrow">เอกสารประกอบ</p><h2 id="article-files-heading">ไฟล์แนบ</h2></div>
                            <x-heroicon-o-paper-clip class="dis-section-icon" aria-hidden="true" />
                        </div>
                        <x-dis-file-picker model="files" label="แนบไฟล์บทความ" :files="$files" limits="PDF, JPEG หรือ PNG · ไม่เกิน 10 MB ต่อไฟล์ · สูงสุด 5 ไฟล์" help="ไฟล์จะเปิดพร้อมฉบับที่เผยแพร่" busy="_removeUpload,submit,publish" />
                    </section>
                </aside>
            </div>
            <div class="dis-article-form-footer">
                <p class="dis-field-note">ตรวจเนื้อหาและไฟล์แนบก่อนเผยแพร่ให้สมาชิก</p>
                <div class="dis-form-actions">
                    <button class="dis-secondary-button" type="submit" wire:loading.attr="disabled" wire:target="submit,publish,files,_removeUpload">บันทึกฉบับร่าง</button>
                    <button class="dis-primary-button" type="button" wire:click="publish" wire:confirm="ยืนยันว่าได้ตรวจสอบเนื้อหาและพร้อมเผยแพร่ให้สมาชิกอ่าน" wire:loading.attr="disabled" wire:target="submit,publish,files,_removeUpload"><x-heroicon-o-paper-airplane aria-hidden="true" /> อนุมัติและเผยแพร่</button>
                </div>
            </div>
        </form>
    </section>
</div>

@script
<script>
    const articleQuillRoot = $wire.$el.querySelector('[data-quill-initial-html]');
    const articleQuillSource = $wire.$el.querySelector('textarea[wire\\:model="body"]');
    if (articleQuillRoot && articleQuillSource) window.DisQuill.mount(articleQuillRoot, articleQuillSource);
</script>
@endscript
