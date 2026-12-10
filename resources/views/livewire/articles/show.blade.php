<div class="dis-app-page" data-ui>
    @php
        $publishedRevision = $article->publishedRevision;
        $visibleRevision = auth()->user()->hasRole('dis') ? $article->latestRevision : $publishedRevision;
    @endphp
    <header class="dis-app-header">
        <div>
            <p class="dis-eyebrow">คลังความรู้ / ฉบับที่ {{ $visibleRevision?->version }}</p>
            <h1>{{ $visibleRevision?->title }}</h1>
        <p class="dis-lede">โดย {{ $visibleRevision?->author->display_name }} · {{ \App\Support\DateTimeDisplay::format($visibleRevision?->created_at) }}</p>
        </div>
        <div class="dis-app-actions">
            <a class="dis-secondary-button" href="{{ route('articles.index') }}">กลับคลังความรู้</a>
            @if (auth()->user()->hasRole('dis') && $article->redacted_at === null)
                <button class="dis-secondary-button dis-button--danger" type="button" wire:click="deleteArticle" wire:loading.attr="disabled" wire:target="deleteArticle" wire:confirm="ยืนยันการลบบทความนี้ รวมฉบับเก่า แท็ก แหล่งอ้างอิง และไฟล์แนบ">
                    <x-heroicon-o-trash aria-hidden="true" />
                    <span>ลบบทความนี้</span>
                </button>
            @endif
        </div>
    </header>

    <section class="dis-case-detail dis-article-detail">
        <div class="dis-detail-heading"><h2>เนื้อหาบทความ</h2><span class="dis-status">{{ match ($article->status) { 'published' => 'เผยแพร่แล้ว', 'withdrawn' => 'ถอนเผยแพร่', default => 'ฉบับร่าง' } }}</span></div>
        @if ($visibleRevision)
            <div class="dis-answer-body">{!! \Illuminate\Support\Str::markdown($visibleRevision->body_markdown, ['html_input' => 'strip']) !!}</div>
            <x-attachments :attachments="$visibleRevision->attachments" :can-revoke="auth()->user()->hasRole('dis') && $article->redacted_at === null" />
            @if ($visibleRevision->keywordTags->isNotEmpty())
                <div class="dis-article-public-tags" aria-label="Keyword tags">
                    <p class="dis-eyebrow">{{ $isDisTeam ? 'Keyword tags' : 'หัวข้อที่เกี่ยวข้อง' }}</p>
                    <div class="dis-tag-list">
                        @foreach ($visibleRevision->keywordTags as $tag)
                            <a class="dis-tag" href="{{ route('tags.show', ['tag' => $tag->id]) }}" aria-label="ค้นหาจากแท็ก {{ $tag->name }}">
                                <x-heroicon-o-tag aria-hidden="true" />
                                <span>{{ $tag->name }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
            @if ($visibleRevision->references->isNotEmpty())
                <section class="dis-answer-references dis-article-references" aria-labelledby="article-references-heading">
                    <div class="dis-detail-heading">
                        <div>
                            <h3 id="article-references-heading">แหล่งอ้างอิง</h3>
                            <p class="dis-field-note">อ้างอิงของฉบับที่กำลังแสดง</p>
                        </div>
                        <x-heroicon-o-book-open class="dis-section-icon" aria-hidden="true" />
                    </div>
                    <ol>
                        @foreach ($visibleRevision->references as $reference)
                            <li>
                                <span>{{ $reference->citation }}</span>
                                @if ($reference->url)
                                    <a href="{{ $reference->url }}" target="_blank" rel="noopener noreferrer">เปิดลิงก์อ้างอิง <span class="dis-sr-only">(เปิดแท็บใหม่)</span></a>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        @endif
        @if ($article->publishedRevision && $article->latestRevision && $article->latestRevision->version > $article->publishedRevision->version && auth()->user()->hasRole('dis'))
            <p class="dis-warning">มีฉบับร่างใหม่กว่า ฉบับเผยแพร่เดิมยังแสดงต่อสมาชิกจนกว่าจะอนุมัติฉบับใหม่</p>
        @endif
    </section>

    @if (auth()->user()->hasRole('dis') && $article->redacted_at === null)
        <section class="dis-case-detail dis-article-editor">
            <div class="dis-detail-heading"><h2>แก้ไขบทความ</h2><span class="dis-status">ฉบับที่ {{ $revisionVersion }}</span></div>
            <form wire:submit="saveDraft" class="dis-form">
                <label>หัวข้อ<input wire:model="title" type="text" maxlength="200" required /></label>
                @error('title') <p class="dis-error">{{ $message }}</p> @enderror
                @php
                    $editorHtml = \Illuminate\Support\Str::markdown($body, ['html_input' => 'strip']);
                    $editorHtml = str_replace(['<thead>', '</thead>', '<th', '</th>'], ['', '', '<td', '</td>'], $editorHtml);
                @endphp
                <div wire:ignore class="dis-quill-shell" data-quill-initial-html="{{ base64_encode($editorHtml) }}"><div data-quill-surface></div></div>
                <textarea wire:model="body" hidden aria-hidden="true"></textarea>
                @error('body') <p class="dis-error">{{ $message }}</p> @enderror
                @error('article') <p class="dis-error">{{ $message }}</p> @enderror
                <p class="dis-field-note">บันทึกร่างจะแยก revision ใหม่ ฉบับเผยแพร่เดิมจะยังอยู่จนกว่าจะอนุมัติ</p>
                <div class="dis-keyword-tags" aria-labelledby="article-edit-tags-heading">
                    <div class="dis-detail-heading">
                        <div>
                            <p class="dis-eyebrow">การจัดหมวดหมู่ภายในทีม</p>
                            <h2 id="article-edit-tags-heading">Keyword tags</h2>
                        </div>
                        <x-heroicon-o-tag class="dis-section-icon" aria-hidden="true" />
                    </div>
                    <p class="dis-field-note">แท็กเป็นของฉบับที่จะบันทึก ไม่เปลี่ยนฉบับเผยแพร่เดิมจนกว่าจะอนุมัติ</p>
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
                    <div class="dis-tag-input-row">
                        <input wire:model.live.debounce.250ms="tagSearch" type="text" maxlength="120" autocomplete="off" placeholder="เช่น vancomycin" aria-label="เพิ่มแท็กหรือสร้างชื่อใหม่" />
                        <button class="dis-secondary-button" type="button" wire:click="addTag">เพิ่มแท็ก</button>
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
                </div>
                @include('livewire.articles.partials.question-types', ['headingId' => 'article-edit-question-types-heading'])
                <section class="dis-answer-reference-editor dis-article-reference-editor" aria-labelledby="article-reference-editor-heading">
                    <div class="dis-detail-heading">
                        <div>
                            <h3 id="article-reference-editor-heading">แหล่งอ้างอิงบทความ</h3>
                            <p class="dis-field-note">ข้อความอ้างอิงจำเป็น ส่วนลิงก์เป็นตัวเลือก และจะบันทึกไปกับฉบับนี้</p>
                        </div>
                        <x-heroicon-o-book-open class="dis-section-icon" aria-hidden="true" />
                    </div>
                    @forelse ($articleReferences as $index => $reference)
                        <div class="dis-reference-row" wire:key="article-reference-{{ $index }}">
                            <label>
                                ข้อความอ้างอิง
                                <input wire:model.live.debounce.300ms="articleReferences.{{ $index }}.citation" type="text" maxlength="2000" required placeholder="เช่น Lexicomp. Vancomycin monograph. 2026." />
                            </label>
                            <label>
                                ลิงก์ (ไม่บังคับ)
                                <input wire:model.live.debounce.300ms="articleReferences.{{ $index }}.url" type="url" maxlength="2048" placeholder="https://example.org/reference" inputmode="url" />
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
                <label>ไฟล์แนบและภาพประกอบ <span class="dis-field-note">PDF, JPEG หรือ PNG · ไม่เกิน 10 MB ต่อไฟล์ · สูงสุด 5 ไฟล์</span>
                    <input wire:model="files" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple aria-describedby="article-revision-file-help" />
                    <span id="article-revision-file-help" class="dis-field-note">ไฟล์ฉบับร่างใหม่จะยังไม่เปิดให้สมาชิกจนกว่าจะอนุมัติ</span>
                    @error('files') <span class="dis-error">{{ $message }}</span> @enderror
                    @error('files.*') <span class="dis-error">{{ $message }}</span> @enderror
                </label>
                <div class="dis-form-actions">
                    <button class="dis-secondary-button" type="submit">บันทึกฉบับร่าง</button>
                    <button class="dis-primary-button" type="button" wire:click="approve">อนุมัติและเผยแพร่</button>
                </div>
            </form>
        </section>

        <section class="dis-case-detail dis-article-history">
            <details><summary>ดูประวัติ {{ $article->revisions->count() }} ฉบับ</summary>
                @foreach ($article->revisions as $revision)
                        <p>ฉบับที่ {{ $revision->version }} · {{ $revision->author->display_name }} · {{ \App\Support\DateTimeDisplay::format($revision->created_at) }}{{ $revision->approved_at ? ' · อนุมัติแล้ว' : ' · ฉบับร่าง' }}</p>
                @endforeach
            </details>
        </section>
    @endif
</div>

@if (auth()->user()->hasRole('dis'))
    @script
    <script>
        const articleQuillRoot = $wire.$el.querySelector('[data-quill-initial-html]');
        const articleQuillSource = $wire.$el.querySelector('textarea[wire\\:model="body"]');
        if (articleQuillRoot && articleQuillSource) window.DisQuill.mount(articleQuillRoot, articleQuillSource);
    </script>
    @endscript
@endif
