<div class="dis-app-page dis-news-page" data-ui>
    <header class="dis-app-header">
        <div>
            <p class="dis-eyebrow">ประกาศภายในโรงพยาบาล</p>
            <h1>ข่าวประกาศ</h1>
            <p class="dis-lede">ติดตามประกาศยา นโยบาย และข่าวสำคัญจากทีมเภสัชกรรม</p>
        </div>
        <div class="dis-app-actions">
            @if ($isDisTeam)
                <a class="dis-primary-button" href="{{ route('news.create') }}"><x-heroicon-o-plus aria-hidden="true" /> สร้างข่าวประกาศ</a>
            @endif
            <a class="dis-secondary-button" href="{{ route('home') }}">กลับหน้าหลัก</a>
        </div>
    </header>

    <section class="dis-search-panel" aria-label="ค้นหาข่าวประกาศ">
        <label class="dis-search-field">ค้นหาหัวเรื่องหรือเนื้อหา
            <input wire:model.live.debounce.250ms="search" type="search" placeholder="เช่น ยาใหม่ หรือนโยบาย" />
        </label>
        <p class="dis-search-meta" role="status">{{ $isSearching ? 'ผลการค้นหา' : 'ข่าวประกาศทั้งหมด' }} {{ $newsItems->count() }} รายการ</p>
    </section>

    <section class="dis-news-list" aria-label="รายการข่าวประกาศ">
        @forelse ($newsItems as $newsItem)
            @php($revision = $isDisTeam ? $newsItem->latestRevision : $newsItem->publishedRevision)
            @if ($revision)
                <article class="dis-news-row">
                    @if ($revision->coverAttachment)
                        <img class="dis-news-row__cover" src="{{ route('attachments.show', ['attachment' => $revision->coverAttachment->id]) }}" alt="ภาพปก {{ $revision->title }}" loading="lazy" />
                    @endif
                    <div class="dis-news-row__content">
                        <a class="dis-news-row__link" href="{{ route('news.show', ['news' => $newsItem->id]) }}">
                            <span class="dis-eyebrow">{{ $newsItem->first_published_at ? 'เผยแพร่ '.\App\Support\DateTimeDisplay::format($newsItem->first_published_at) : 'ฉบับร่าง' }}</span>
                            <h2>{{ $revision->title }}</h2>
                            <p>{{ \Illuminate\Support\Str::limit(strip_tags(\Illuminate\Support\Str::markdown($revision->body_markdown, ['html_input' => 'strip'])), 220) }}</p>
                        </a>
                        <p class="dis-news-row__meta">โดย {{ $revision->author->display_name }} · อัปเดต {{ \App\Support\DateTimeDisplay::format($revision->updated_at) }}</p>
                    </div>
                    @if ($isDisTeam)
                        <span class="dis-status">{{ $newsItem->status === 'published' ? 'เผยแพร่แล้ว' : 'ฉบับร่าง' }}</span>
                    @endif
                </article>
            @endif
        @empty
            <div class="dis-empty-state"><h2>{{ $isSearching ? 'ไม่พบข่าวประกาศ' : 'ยังไม่มีข่าวประกาศ' }}</h2><p>{{ $isSearching ? 'ลองใช้คำค้นอื่น' : 'ข่าวที่เผยแพร่แล้วจะแสดงที่นี่' }}</p></div>
        @endforelse
    </section>
</div>
