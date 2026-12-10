<div class="dis-app-page" data-ui>
    <header class="dis-app-header dis-tag-results-header">
        <div>
            <h1>{{ $visibleTag?->name ?? 'ผลการค้นหา' }}</h1>
            <p class="dis-lede">ผลลัพธ์ถูกแยกตามประเภทเนื้อหาและสิทธิ์การเข้าถึงของคุณ</p>
        </div>
        <div class="dis-app-actions">
            <a class="dis-secondary-button" href="{{ route('articles.index') }}">กลับคลังความรู้</a>
            @if ($isDisTeam)
                <a class="dis-secondary-button" href="{{ route('cases.index') }}">กลับรายการเคส</a>
            @endif
        </div>
    </header>

    @if ($articles->isEmpty() && $cases->isEmpty())
        <section class="dis-empty-state dis-tag-empty" aria-live="polite">
            <x-heroicon-o-magnifying-glass aria-hidden="true" />
            <h2>ไม่พบผลลัพธ์ที่เข้าถึงได้</h2>
            <p>แท็กนี้อาจยังไม่มีเนื้อหาที่เผยแพร่ หรือเนื้อหาถูกถอน/ปกปิดแล้ว</p>
        </section>
    @else
        <div class="dis-tag-results-grid">
            <section class="dis-tag-results-group" aria-labelledby="tag-articles-heading">
                <div class="dis-tag-results-heading">
                    <div>
                        <h2 id="tag-articles-heading">บทความ</h2>
                        <p>{{ $articles->count() }} รายการที่เข้าถึงได้</p>
                    </div>
                    <x-heroicon-o-book-open class="dis-section-icon" aria-hidden="true" />
                </div>
                @forelse ($articles as $article)
                    @php($revision = $isDisTeam ? ($article->latestRevision ?? $article->publishedRevision) : $article->publishedRevision)
                    @if ($revision)
                        <a class="dis-tag-result-row" href="{{ route('articles.show', ['article' => $article->id]) }}">
                            <span>
                                <span class="dis-eyebrow">ฉบับที่ {{ $revision->version }}</span>
                                <strong>{{ $revision->title }}</strong>
                                <small>โดย {{ $revision->author->display_name }} · {{ \App\Support\DateTimeDisplay::format($revision->created_at) }}</small>
                            </span>
                            @if ($isDisTeam)
                                <span class="dis-status">{{ match ($article->status) { 'published' => 'เผยแพร่แล้ว', default => 'ฉบับร่าง' } }}</span>
                            @endif
                        </a>
                    @endif
                @empty
                    <p class="dis-tag-group-empty">ยังไม่มีบทความที่เผยแพร่และเข้าถึงได้</p>
                @endforelse
            </section>

            @if ($isDisTeam)
                <section class="dis-tag-results-group" aria-labelledby="tag-cases-heading">
                    <div class="dis-tag-results-heading">
                        <div>
                            <h2 id="tag-cases-heading">เคส</h2>
                            <p>{{ $cases->count() }} รายการในขอบเขตทีม DIS</p>
                        </div>
                        <x-heroicon-o-briefcase class="dis-section-icon" aria-hidden="true" />
                    </div>
                    @forelse ($cases as $case)
                        <a class="dis-tag-result-row" href="{{ route('cases.show', ['case' => $case->id]) }}">
                            <span>
                                <strong>{{ $case->subject }}</strong>
                                <small>ผู้ถาม: {{ $case->requester->display_name }} · {{ \App\Support\DateTimeDisplay::format($case->created_at) }}</small>
                            </span>
                            <span class="dis-status">{{ match ($case->status) { 'in_progress' => 'กำลังดำเนินการ', 'answered' => 'ตอบแล้ว', 'closed' => 'ปิดเคส', default => 'รอรับงาน' } }}</span>
                        </a>
                    @empty
                        <p class="dis-tag-group-empty">ยังไม่มีเคสในขอบเขตทีม DIS</p>
                    @endforelse
                </section>
            @endif
        </div>
    @endif
</div>
