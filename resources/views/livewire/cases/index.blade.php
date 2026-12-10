@php
    $caseListQuery = [
        'search' => $search,
        'status' => $status,
        'question_type' => $questionTypeFilter,
    ];
    if ($isDisTeam) {
        $caseListQuery['view'] = $view;
    }
@endphp

<div class="dis-app-page" data-ui wire:key="case-root">
    <header class="dis-app-header">
        <div>
            <p class="dis-eyebrow">{{ $isDisTeam ? 'คิวทีม DIS' : 'พื้นที่ส่วนตัว' }}</p>
            <h1>{{ $isDisTeam ? 'เคสที่รอทีมดูแล' : 'คำปรึกษาของคุณ' }}</h1>
            <p class="dis-lede">{{ $isDisTeam ? 'รายการเคสทั้งหมดที่ส่งเข้ามาในหน่วยงานนี้' : 'ติดตามคำถามและสถานะการรับเรื่องของคุณ' }}</p>
        </div>
        <div class="dis-app-actions">
            <a class="dis-secondary-button" href="{{ route('home') }}">กลับหน้าหลัก</a>
            <a class="dis-primary-button" href="{{ route('cases.create') }}">ส่งคำปรึกษา</a>
        </div>
    </header>

    <section class="dis-search-panel" aria-label="ค้นหาเคส">
        <label class="dis-search-field">ค้นหาเคสหรือบทสนทนา
            <input wire:model.live.debounce.250ms="search" type="search" placeholder="เช่น อาการไม่พึงประสงค์ หรือ warfarin" />
        </label>
        <label class="dis-search-field">สถานะ
            <select wire:model.live="status">
                <option value="all">ทุกสถานะ</option>
                <option value="pending">รอรับงาน</option>
                <option value="in_progress">กำลังดำเนินการ</option>
                <option value="answered">ตอบแล้ว</option>
                <option value="closed">ปิดเคส</option>
            </select>
        </label>
        @if ($isDisTeam)
            <label class="dis-search-field">ประเภทคำถาม
                <select wire:model.live="questionTypeFilter">
                    <option value="all">ทุกประเภท</option>
                    @foreach ($questionTypeOptions as $type => $label)
                        <option value="{{ $type }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="dis-case-view-toggle" role="group" aria-label="รูปแบบการแสดงเคส">
                <span class="dis-case-view-toggle__label">มุมมอง</span>
                <a class="dis-case-view-toggle__link {{ $view === 'kanban' ? 'is-active' : '' }}" href="{{ route('cases.index', array_merge($caseListQuery, ['view' => 'kanban'])) }}" aria-current="{{ $view === 'kanban' ? 'page' : 'false' }}">Kanban</a>
                <a class="dis-case-view-toggle__link {{ $view === 'table' ? 'is-active' : '' }}" href="{{ route('cases.index', array_merge($caseListQuery, ['view' => 'table'])) }}" aria-current="{{ $view === 'table' ? 'page' : 'false' }}">รายการ</a>
            </div>
        @endif
        <p class="dis-search-meta" role="status">{{ $hasFilters ? 'ผลการค้นหา' : 'รายการ' }} {{ $totalCaseCount }} เคส</p>
    </section>

    @if ($view === 'kanban')
        <section class="dis-case-kanban" aria-label="Kanban เคส">
            @foreach ($kanbanColumns as $statusKey => $column)
                <section class="dis-case-kanban__column" aria-labelledby="case-column-{{ $statusKey }}">
                    <header class="dis-case-kanban__heading">
                        <h2 id="case-column-{{ $statusKey }}">{{ $column['label'] }}</h2>
                        <span class="dis-case-kanban__count" aria-label="{{ $column['count'] }} เคส">{{ $column['count'] }}</span>
                    </header>

                    @if ($column['cases']->isEmpty())
                        <p class="dis-case-kanban__empty">{{ $hasFilters ? 'ไม่พบเคสที่ตรงกับตัวกรอง' : 'ยังไม่มีเคส' }}</p>
                    @else
                        <div class="dis-case-kanban__cards">
                            @foreach ($column['cases'] as $case)
                                @php
                                    $caseLinkQuery = [
                                        'case' => $case->id,
                                        'from' => 'cases',
                                        'search' => $search,
                                        'status' => $status,
                                        'question_type' => $questionTypeFilter,
                                        'view' => $view,
                                    ];
                                @endphp
                                <article class="dis-case-kanban__card">
                                    <a class="dis-case-kanban__link" href="{{ route('cases.show', $caseLinkQuery) }}">
                                        <h3>{{ $case->subject }}</h3>
                                        <div class="dis-case-kanban__badges">
                                            <span class="dis-status {{ $statusKey === 'in_progress' ? 'is-in-progress' : ($statusKey === 'answered' ? 'is-answered' : ($statusKey === 'closed' ? 'is-closed' : 'is-pending')) }}">{{ $column['label'] }}</span>
                                            <span class="dis-priority {{ $case->priority === 'urgent' ? 'is-urgent' : 'is-normal' }}">{{ $case->priority === 'urgent' ? 'เร่งด่วน' : 'ปกติ' }}</span>
                                        </div>
                                        <dl class="dis-case-kanban__meta">
                                            <div><dt>ผู้รับผิดชอบ</dt><dd>{{ $case->assignee?->display_name ?: 'ยังไม่มี' }}</dd></div>
                                            <div><dt>อัปเดตล่าสุด</dt><dd>{{ \App\Support\DateTimeDisplay::format($case->updated_at ?? $case->created_at) }}</dd></div>
                                        </dl>
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    @if ($column['hasMore'])
                        <button class="dis-secondary-button dis-case-kanban__load" type="button" wire:click="loadMore('{{ $statusKey }}')" wire:loading.attr="disabled" wire:target="loadMore('{{ $statusKey }}')">
                            <span wire:loading.remove wire:target="loadMore('{{ $statusKey }}')">โหลดเพิ่ม (อีก {{ $column['count'] - $column['cases']->count() }})</span>
                            <span wire:loading wire:target="loadMore('{{ $statusKey }}')">กำลังโหลด…</span>
                        </button>
                    @endif
                </section>
            @endforeach
        </section>
    @elseif ($cases->isEmpty())
        <section class="dis-empty-state">
            <h2>{{ $hasFilters ? 'ไม่พบเคส' : 'ยังไม่มีเคสในรายการ' }}</h2>
            <p>{{ $hasFilters ? 'ลองใช้คำค้นหรือสถานะอื่น' : ($isDisTeam ? 'เมื่อมีผู้ถามส่งคำปรึกษา เคสจะแสดงที่นี่' : 'เริ่มต้นด้วยการส่งคำถามพร้อมบริบทที่จำเป็นให้ทีม DIS') }}</p>
            @unless ($isDisTeam)
                <a class="dis-primary-button" href="{{ route('cases.create') }}">ส่งคำถามแรก</a>
            @endunless
        </section>
    @else
        <section class="dis-case-list" aria-label="รายการเคส">
            @foreach ($cases as $case)
                @php
                    $caseLinkQuery = [
                        'case' => $case->id,
                        'from' => 'cases',
                        'search' => $search,
                        'status' => $status,
                        'question_type' => $questionTypeFilter,
                    ];
                    if ($isDisTeam) {
                        $caseLinkQuery['view'] = $view;
                    }
                @endphp
                <article class="dis-case-row">
                    <div class="dis-case-row-content">
                        <a class="dis-case-row-link" href="{{ route('cases.show', $caseLinkQuery) }}">
                            <h2>{{ $case->subject }}</h2>
                            @php($approvedAnswer = $case->visibleApprovedAnswerRevisions->first())
                            <p class="dis-case-row-attribution">
                                <span>ผู้ถาม: {{ $case->requester->display_name }}</span>
                                <span>ส่งเมื่อ {{ \App\Support\DateTimeDisplay::format($case->created_at) }}</span>
                                @if ($approvedAnswer?->author)
                                    <span>ผู้ตอบ: {{ $approvedAnswer->author->display_name }}</span>
                                    <span>ตอบเมื่อ {{ \App\Support\DateTimeDisplay::format($approvedAnswer->approved_at) }}</span>
                                @else
                                    <span>ยังไม่มีคำตอบ</span>
                                @endif
                            </p>
                            @if ($isSearching)<p class="dis-search-snippet">{{ \Illuminate\Support\Str::limit($case->question, 180) }}</p>@endif
                            @if ($isDisTeam && $case->questionTypeSelections->isNotEmpty())
                                <div class="dis-case-type-list" aria-label="ประเภทคำถาม">
                                    @foreach ($case->questionTypeSelections as $selection)
                                        <span class="dis-case-type-pill">{{ $questionTypeOptions[$selection->type] ?? $selection->type }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </a>
                        @if ($isDisTeam && $case->keywordTags->isNotEmpty())
                            <div class="dis-tag-list dis-case-row-tags" aria-label="Keyword tags">
                                @foreach ($case->keywordTags as $tag)
                                    <a class="dis-tag" href="{{ route('tags.show', ['tag' => $tag->id]) }}" aria-label="ค้นหาจากแท็ก {{ $tag->name }}">
                                        <x-heroicon-o-tag aria-hidden="true" />
                                        <span>{{ $tag->name }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="dis-case-meta">
                        @php($statusClass = match ($case->status) { 'in_progress' => 'is-in-progress', 'answered' => 'is-answered', 'closed' => 'is-closed', default => 'is-pending' })
                        <span class="dis-status {{ $statusClass }}">{{ match ($case->status) { 'in_progress' => 'กำลังดำเนินการ', 'answered' => 'ตอบแล้ว', 'closed' => 'ปิดเคส', default => 'รอรับงาน' } }}</span>
                        <span class="dis-priority {{ $case->priority === 'urgent' ? 'is-urgent' : 'is-normal' }}">{{ $case->priority === 'urgent' ? 'เร่งด่วน' : 'ปกติ' }}</span>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
</div>
