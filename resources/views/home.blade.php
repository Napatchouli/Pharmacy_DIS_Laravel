<x-layouts.auth>
    @php($monthlyNews = $monthlyNews ?? collect())
    <div class="dis-dashboard">
        <header class="dis-dashboard-header">
            <div>
                <p class="dis-eyebrow">Workspace</p>
                <h1>สวัสดี, {{ auth()->user()->display_name }}</h1>
                <p class="dis-lede">บริการถาม-ตอบข้อมูลเภสัชสารสนเทศ</p>
            </div>
            <div class="dis-home-shortcuts">
                <section class="dis-dashboard-actions" aria-label="ทางลัดการทำงาน">
                    <a class="dis-primary-button" href="{{ route('cases.create') }}"><x-heroicon-o-plus aria-hidden="true" /> ส่งคำขอ Consult</a>
                    <a class="dis-secondary-button" href="{{ route('cases.index') }}"><x-heroicon-o-folder aria-hidden="true" /> ดูเคสของฉัน</a>
                    <a class="dis-secondary-button" href="{{ route('articles.index') }}"><x-heroicon-o-book-open aria-hidden="true" /> อ่านบทความความรู้</a>
                    <a class="dis-secondary-button" href="{{ route('news.index') }}"><x-heroicon-o-megaphone aria-hidden="true" /> ข่าวประกาศ</a>
                    @if (auth()->user()->hasRole('dis'))
                        <a class="dis-secondary-button" href="{{ route('articles.create') }}"><x-heroicon-o-pencil-square aria-hidden="true" /> เขียนบทความ</a>
                        <a class="dis-secondary-button" href="{{ route('news.create') }}"><x-heroicon-o-megaphone aria-hidden="true" /> สร้างข่าวประกาศ</a>
                    @endif
                </section>
                @if (auth()->user()->hasRole('admin'))
                    <p class="dis-admin-link"><a href="{{ route('admin.users') }}"><x-heroicon-o-cog-6-tooth aria-hidden="true" /> เปิดการจัดการบัญชีและสิทธิ์</a></p>
                @endif
            </div>
        </header>

        <section class="dis-dashboard-news" @if ($latestArticles->isNotEmpty()) data-dis-news-carousel="บทความ" style="--carousel-visible: {{ min(3, $latestArticles->count()) }}" @endif aria-labelledby="home-articles-title">
            <div class="dis-dashboard-news__heading">
                <h2 id="home-articles-title">บทความล่าสุด</h2>
                <a class="dis-secondary-button" href="{{ route('articles.index') }}">ดูบทความทั้งหมด</a>
            </div>
            @if ($latestArticles->isEmpty())
                <p class="dis-field-note">ยังไม่มีบทความที่เผยแพร่</p>
            @else
                <div class="dis-dashboard-news__viewport" data-dis-news-viewport>
                    <div class="dis-dashboard-news__track" data-dis-news-track>
                        @foreach ($latestArticles as $article)
                            @php($revision = $article->publishedRevision)
                            <article class="dis-dashboard-news__slide" data-dis-news-slide role="group" aria-roledescription="สไลด์" aria-label="{{ $loop->iteration }} จาก {{ $latestArticles->count() }}">
                                <div class="dis-dashboard-news__body">
                                    <h3><a href="{{ route('articles.show', $article) }}">{{ $revision->title }}</a></h3>
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags(\Illuminate\Support\Str::markdown($revision->body_markdown, ['html_input' => 'strip'])), 150) }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
                @if ($latestArticles->count() > 1)
                    <div class="dis-dashboard-news__controls" data-dis-news-controls>
                        <div class="dis-dashboard-news__dots" data-dis-news-dots role="tablist" aria-label="ตำแหน่งบทความ"></div>
                    </div>
                @endif
            @endif
        </section>

        @if ($monthlyNews->isNotEmpty())
            <section class="dis-dashboard-news" data-dis-news-carousel style="--carousel-visible: {{ min(3, $monthlyNews->count()) }}" aria-labelledby="dashboard-news-title">
                <div class="dis-dashboard-news__heading">
                    <div>
                        <p class="dis-card-kicker">อัปเดตประจำเดือน</p>
                        <h2 id="dashboard-news-title">ข่าวประกาศเดือนนี้</h2>
                        <p>ข่าวที่เผยแพร่ครั้งแรกในเดือนปัจจุบัน เรียงจากล่าสุดก่อน</p>
                    </div>
                    <a class="dis-link-button" href="{{ route('news.index') }}">ดูข่าวทั้งหมด <x-heroicon-o-arrow-up-right aria-hidden="true" /></a>
                </div>

                <div class="dis-dashboard-news__viewport" data-dis-news-viewport>
                    <div class="dis-dashboard-news__track" data-dis-news-track>
                        @foreach ($monthlyNews as $newsItem)
                            @php($revision = $newsItem->publishedRevision)
                            @if ($revision)
                                <article class="dis-dashboard-news__slide" data-dis-news-slide role="group" aria-roledescription="สไลด์" aria-label="{{ $loop->iteration }} จาก {{ $monthlyNews->count() }}">
                                    @if ($revision->coverAttachment)
                                        <img class="dis-dashboard-news__cover" src="{{ route('attachments.show', ['attachment' => $revision->coverAttachment->id]) }}" alt="ภาพปก {{ $revision->title }}" loading="lazy" />
                                    @else
                                        <div class="dis-dashboard-news__cover dis-dashboard-news__cover--empty" aria-hidden="true"><x-heroicon-o-megaphone /></div>
                                    @endif
                                    <div class="dis-dashboard-news__body">
                                        <time datetime="{{ $newsItem->first_published_at?->toIso8601String() }}">เผยแพร่ {{ \App\Support\DateTimeDisplay::format($newsItem->first_published_at) }}</time>
                                        <h3><a href="{{ route('news.show', ['news' => $newsItem->id]) }}">{{ $revision->title }}</a></h3>
                                        <p>{{ \Illuminate\Support\Str::limit(strip_tags(\Illuminate\Support\Str::markdown($revision->body_markdown, ['html_input' => 'strip'])), 150) }}</p>
                                        <a class="dis-dashboard-news__read" href="{{ route('news.show', ['news' => $newsItem->id]) }}">อ่านประกาศ <x-heroicon-o-arrow-right aria-hidden="true" /></a>
                                    </div>
                                </article>
                            @endif
                        @endforeach
                    </div>
                </div>

                @if ($monthlyNews->count() > 1)
                    <div class="dis-dashboard-news__controls" data-dis-news-controls>
                        <div class="dis-dashboard-news__dots" data-dis-news-dots role="tablist" aria-label="ตำแหน่งข่าวประกาศ"></div>
                    </div>
                @endif
            </section>
        @else
            <section class="dis-dashboard-news dis-dashboard-news--empty" aria-labelledby="dashboard-news-empty-title">
                <div>
                    <p class="dis-card-kicker">อัปเดตประจำเดือน</p>
                    <h2 id="dashboard-news-empty-title">ยังไม่มีข่าวประกาศเดือนนี้</h2>
                    <p>ติดตามประกาศย้อนหลังทั้งหมดได้จากหน้าข่าวประกาศ</p>
                </div>
                <a class="dis-secondary-button" href="{{ route('news.index') }}"><x-heroicon-o-megaphone aria-hidden="true" /> ดูข่าวประกาศทั้งหมด</a>
            </section>
        @endif

    </div>
</x-layouts.auth>

<script>
    document.querySelectorAll('[data-dis-news-carousel]').forEach((root) => {
        const label = root.dataset.disNewsCarousel || 'ข่าว';

        const track = root.querySelector('[data-dis-news-track]');
        const slides = [...root.querySelectorAll('[data-dis-news-slide]')];
        const previous = root.querySelector('[data-dis-news-prev]');
        const next = root.querySelector('[data-dis-news-next]');
        const dots = root.querySelector('[data-dis-news-dots]');
        const controls = root.querySelector('[data-dis-news-controls]');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let currentPage = 0;
        let visible = 1;
        let hovering = false;
        let timer = null;

        const pageCount = () => Math.max(1, Math.ceil(slides.length / visible));
        const setVisible = () => {
            visible = Math.min(window.matchMedia('(max-width: 760px)').matches ? 1 : 3, slides.length);
            root.style.setProperty('--carousel-visible', visible);
            currentPage = Math.min(currentPage, pageCount() - 1);
        };
        const step = () => (slides[0]?.getBoundingClientRect().width ?? 0) + (parseFloat(getComputedStyle(track).gap) || 0);
        const renderDots = () => {
            if (!dots) return;
            dots.replaceChildren(...Array.from({ length: pageCount() }, (_, page) => {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'dis-dashboard-news__dot';
                dot.setAttribute('role', 'tab');
                dot.setAttribute('aria-label', `แสดง${label}ชุดที่ ${page + 1}`);
                dot.addEventListener('click', () => goTo(page));
                return dot;
            }));
        };
        const render = () => {
            const offset = currentPage * visible * step();
            track.style.transform = `translate3d(-${offset}px, 0, 0)`;
            slides.forEach((slide, index) => {
                const isVisible = index >= currentPage * visible && index < (currentPage + 1) * visible;
                slide.setAttribute('aria-hidden', String(!isVisible));
                slide.querySelectorAll('a').forEach((link) => { link.tabIndex = isVisible ? 0 : -1; });
            });
            [...(dots?.children ?? [])].forEach((dot, index) => {
                dot.classList.toggle('is-active', index === currentPage);
                dot.setAttribute('aria-selected', String(index === currentPage));
            });
            if (controls) controls.hidden = pageCount() <= 1;
            if (previous) previous.disabled = currentPage === 0;
            if (next) next.disabled = currentPage === pageCount() - 1;
        };
        const goTo = (page) => {
            currentPage = Math.max(0, Math.min(page, pageCount() - 1));
            render();
            restart();
        };
        const restart = () => {
            window.clearInterval(timer);
            timer = null;
            if (pageCount() > 1 && !hovering && !root.contains(document.activeElement) && !reducedMotion.matches) {
                timer = window.setInterval(() => goTo((currentPage + 1) % pageCount()), 5000);
            }
        };

        previous?.addEventListener('click', () => goTo(currentPage - 1));
        next?.addEventListener('click', () => goTo(currentPage + 1));
        root.addEventListener('mouseenter', () => { hovering = true; restart(); });
        root.addEventListener('mouseleave', () => { hovering = false; restart(); });
        root.addEventListener('focusin', restart);
        root.addEventListener('focusout', (event) => {
            if (!root.contains(event.relatedTarget)) queueMicrotask(restart);
        });
        root.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') { event.preventDefault(); goTo(currentPage - 1); }
            if (event.key === 'ArrowRight') { event.preventDefault(); goTo(currentPage + 1); }
            if (event.key === 'Home') { event.preventDefault(); goTo(0); }
            if (event.key === 'End') { event.preventDefault(); goTo(pageCount() - 1); }
        });
        reducedMotion.addEventListener?.('change', restart);
        window.addEventListener('resize', () => { setVisible(); renderDots(); render(); restart(); }, { passive: true });
        setVisible();
        renderDots();
        render();
        restart();
    });
</script>
