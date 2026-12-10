<div class="dis-app-page" data-ui>
    <header class="dis-app-header">
        <div>
            <p class="dis-eyebrow">คลังความรู้</p>
            <h1>บทความยา</h1>
            <p class="dis-lede">เนื้อหาที่ทีม DIS เรียบเรียงและตรวจข้อมูลก่อนเผยแพร่</p>
        </div>
        <div class="dis-app-actions">
            @if ($isDisTeam)<a class="dis-primary-button" href="{{ route('articles.create') }}">เขียนบทความ</a>@endif
            <a class="dis-secondary-button" href="{{ route('home') }}">กลับพื้นที่ทำงาน</a>
        </div>
    </header>

    <section class="dis-search-panel" aria-label="ค้นหาบทความ">
        <label class="dis-search-field">ค้นหาคำไทยหรืออังกฤษ
            <input wire:model.live.debounce.250ms="search" type="search" placeholder="เช่น warfarin หรือ ขนาดยา" />
        </label>
        <p class="dis-search-meta" role="status">{{ $isSearching ? 'ผลการค้นหา' : 'บทความทั้งหมด' }} {{ $articles->count() }} รายการ</p>
        @if ($isSearching)
            <p class="dis-search-note">ค้นหาเฉพาะบทความที่เผยแพร่แล้ว</p>
        @endif
    </section>

    <section class="dis-article-list">
        @forelse ($articles as $article)
            @php($revision = $article->publishedRevision ?? ($isDisTeam ? $article->latestRevision : null))
            @if ($revision)
                <article class="dis-article-row">
                    <div class="dis-article-row-content">
                        <a class="dis-article-row-link" href="{{ route('articles.show', ['article' => $article->id]) }}">
                        <span class="dis-eyebrow">ฉบับที่ {{ $revision->version }}</span>
                        <h2>{{ $revision->title }}</h2>
                    <p>โดย {{ $revision->author->display_name }} · {{ \App\Support\DateTimeDisplay::format($revision->created_at) }}</p>
                        </a>
                        @if ($revision->keywordTags->isNotEmpty())
                            <div class="dis-tag-list dis-article-row-tags" aria-label="Keyword tags">
                                @foreach ($revision->keywordTags as $tag)
                                    <a class="dis-tag" href="{{ route('tags.show', ['tag' => $tag->id]) }}" aria-label="ค้นหาจากแท็ก {{ $tag->name }}">
                                        <x-heroicon-o-tag aria-hidden="true" />
                                        <span>{{ $tag->name }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                        @if ($isSearching)<p class="dis-search-snippet">{{ \Illuminate\Support\Str::limit(strip_tags($revision->body_markdown), 180) }}</p>@endif
                    </div>
                    @if ($isDisTeam)
                        <span class="dis-status">{{ match ($article->status) { 'published' => 'เผยแพร่แล้ว', 'withdrawn' => 'ถอนเผยแพร่', default => 'ฉบับร่าง' } }}</span>
                    @endif
                </article>
            @endif
        @empty
            <div class="dis-empty-state"><h2>{{ $isSearching ? 'ไม่พบบทความ' : 'ยังไม่มีบทความ' }}</h2><p>{{ $isSearching ? 'ลองใช้คำค้นอื่น' : 'บทความที่อนุมัติแล้วจะแสดงที่นี่' }}</p></div>
        @endforelse
    </section>
</div>
