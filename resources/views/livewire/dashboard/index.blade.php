<div class="dis-dashboard-page dis-app-page">
    <header class="dis-app-header dis-dashboard-header">
        <div>
            <p class="dis-eyebrow">ทีม DIS / Dashboard</p>
            <h1>ภาพรวมการปรึกษา</h1>
            <p class="dis-lede">ดูปริมาณเคส ระดับความเร่งด่วน เวลาเฉลี่ยถึงคำตอบหลักครั้งแรก และประเภทคำถามในช่วงเวลาเดียวกัน</p>
        </div>
        <a class="dis-secondary-button" href="{{ route('home') }}">กลับหน้าหลัก</a>
    </header>

    <form class="dis-dashboard-filter" aria-label="ตัวกรองช่วงเวลา">
        <label class="dis-dashboard-filter__field">
            <span>ปี</span>
            <select wire:model.live="year" aria-label="เลือกปี">
                @foreach ($availableYears as $availableYear)
                    <option value="{{ $availableYear }}">{{ $availableYear }}</option>
                @endforeach
            </select>
        </label>
        <label class="dis-dashboard-filter__field">
            <span>เดือน</span>
            <select wire:model.live="month" aria-label="เลือกเดือน">
                <option value="all">ทั้งปี</option>
                @foreach (range(1, 12) as $monthNumber)
                    <option value="{{ $monthNumber }}">{{ \Illuminate\Support\Carbon::create()->month($monthNumber)->translatedFormat('F') }}</option>
                @endforeach
            </select>
        </label>
        <p class="dis-dashboard-filter__note">ช่วงข้อมูล: {{ $dashboard['period']['label'] }} · ยึดวันที่ส่งเคสตามเวลาไทย</p>
    </form>

    <section class="dis-dashboard-summary" aria-label="ตัวชี้วัดภาพรวม">
        <article class="dis-dashboard-stat is-primary">
            <span class="dis-card-kicker">จำนวนคำถาม</span>
            <strong>{{ $dashboard['total'] }}</strong>
            <p>นับหนึ่งครั้งต่อเคส รวมเคสที่ยังไม่ตอบ</p>
        </article>
        <article class="dis-dashboard-stat">
            <span class="dis-card-kicker">ปกติ</span>
            <strong>{{ $dashboard['priority']['normal'] }}</strong>
            <p>ตามระดับความเร่งด่วนปัจจุบัน</p>
        </article>
        <article class="dis-dashboard-stat is-urgent">
            <span class="dis-card-kicker">เร่งด่วน</span>
            <strong>{{ $dashboard['priority']['urgent'] }}</strong>
            <p>ตามระดับความเร่งด่วนปัจจุบัน</p>
        </article>
    </section>

    <section class="dis-dashboard-section" aria-labelledby="dashboard-priority-heading">
        <div class="dis-dashboard-section__heading">
            <div>
                <p class="dis-card-kicker">Current urgency</p>
                <h2 id="dashboard-priority-heading">ระดับความเร่งด่วน</h2>
            </div>
            <span class="dis-dashboard-section__meta">{{ $dashboard['total'] }} เคสในช่วงที่เลือก</span>
        </div>
        <div class="dis-dashboard-bars" role="list" aria-label="จำนวนเคสตามระดับความเร่งด่วน">
            @php($maxPriority = max(1, max($dashboard['priority'])))
            @foreach ([['key' => 'normal', 'label' => 'ปกติ'], ['key' => 'urgent', 'label' => 'เร่งด่วน']] as $priority)
                <div class="dis-dashboard-bar" role="listitem">
                    <div class="dis-dashboard-bar__label"><span>{{ $priority['label'] }}</span><strong>{{ $dashboard['priority'][$priority['key']] }}</strong></div>
                    <div class="dis-dashboard-bar__track"><span style="width: {{ ($dashboard['priority'][$priority['key']] / $maxPriority) * 100 }}%"></span></div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="dis-dashboard-section" aria-labelledby="dashboard-response-heading">
        <div class="dis-dashboard-section__heading">
            <div>
                <p class="dis-card-kicker">First approved answer</p>
                <h2 id="dashboard-response-heading">เวลาเฉลี่ยถึงคำตอบหลักครั้งแรก</h2>
            </div>
            <span class="dis-dashboard-section__meta">ไม่ใช่ตัวชี้วัด SLA</span>
        </div>
        <div class="dis-dashboard-response-grid">
            @foreach (['normal' => 'ปกติ', 'urgent' => 'เร่งด่วน'] as $priorityKey => $priorityLabel)
                @php($response = $dashboard['response_times'][$priorityKey])
                <article class="dis-dashboard-response-card {{ $priorityKey === 'urgent' ? 'is-urgent' : '' }}">
                    <span class="dis-card-kicker">{{ $priorityLabel }}</span>
                    <strong>{{ $formatDuration($response['average_seconds']) }}</strong>
                    <p>จากตัวอย่างที่ใช้คำนวณ {{ $response['sample_count'] }} เคส</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="dis-dashboard-section" aria-labelledby="dashboard-types-heading">
        <div class="dis-dashboard-section__heading">
            <div>
                <p class="dis-card-kicker">Question types</p>
                <h2 id="dashboard-types-heading">อันดับประเภทคำถาม</h2>
            </div>
            <span class="dis-dashboard-section__meta">เรียงจากจำนวนเคสมากไปน้อย</span>
        </div>
        @if (count($dashboard['question_types']) > 0)
            @php($maxQuestionType = max(1, $dashboard['question_types'][0]['count']))
            <ol class="dis-dashboard-ranking">
                @foreach ($dashboard['question_types'] as $questionType)
                    <li>
                        <div class="dis-dashboard-ranking__label"><span>{{ $questionType['label'] }}</span><strong>{{ $questionType['count'] }}</strong></div>
                        <div class="dis-dashboard-bar__track"><span style="width: {{ ($questionType['count'] / $maxQuestionType) * 100 }}%"></span></div>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="dis-dashboard-empty">ช่วงนี้ยังไม่มีประเภทคำถามสำหรับจัดอันดับ</p>
        @endif
    </section>
</div>
