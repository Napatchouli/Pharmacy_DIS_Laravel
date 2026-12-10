<div class="dis-app-page dis-history-page" data-ui wire:key="history-root">
    <header class="dis-app-header">
        <div>
            <p class="dis-eyebrow">ตรวจสอบย้อนหลัง</p>
            <h1>ประวัติการทำงาน</h1>
            <p class="dis-lede">แสดงการเปลี่ยนแปลงบทความและการอนุมัติคำตอบเคสที่สำเร็จ โดยไม่เก็บเนื้อหาหรือไฟล์แนบไว้ในประวัติ</p>
        </div>
        <div class="dis-app-actions">
            <a class="dis-secondary-button" href="{{ route('home') }}">กลับหน้าหลัก</a>
        </div>
    </header>

    <section class="dis-data-table-shell" aria-labelledby="article-history-title">
        <div class="dis-data-table-heading">
            <div>
                <p class="dis-panel-kicker">บทความ</p>
                <h2 id="article-history-title">ประวัติบทความ</h2>
            </div>
            <p class="dis-data-table-hint">บันทึกเฉพาะการเผยแพร่ การบันทึกฉบับแก้ไขสำเร็จ และการลบ</p>
        </div>

        <div class="dis-data-table-scroll" tabindex="0" aria-label="ตารางประวัติบทความ เลื่อนซ้ายขวาได้บนหน้าจอแคบ">
            <table class="dis-data-table dis-history-table">
                <caption class="dis-sr-only">ประวัติการเผยแพร่ แก้ไข และลบบทความ</caption>
                <thead>
                    <tr>
                        <th scope="col">วัน/เดือน/ปี และเวลา</th>
                        <th class="dis-history-table__article-title" scope="col">หัวเรื่องบทความ</th>
                        <th scope="col">Username</th>
                        <th scope="col">การกระทำ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($articleHistories as $history)
                        <tr wire:key="article-history-{{ $history->id }}">
                            <td class="dis-history-table__date">{{ \App\Support\DateTimeDisplay::format($history->occurred_at) }}</td>
                            <th scope="row">{{ $history->title ?: \App\Services\ArticleHistoryRecorder::DELETED_TITLE }}</th>
                            <td><code>{{ $history->username }}</code></td>
                            <td>{{ match ($history->action) {
                                'published' => 'เผยแพร่',
                                'edited' => 'บันทึกการแก้ไขสำเร็จ',
                                'deleted' => 'ลบ',
                                default => $history->action,
                            } }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="dis-data-table-empty">
                                    <strong>ยังไม่มีประวัติบทความ</strong>
                                    <span>เมื่อมีการเปลี่ยนแปลงบทความที่สำเร็จ ระบบจะแสดงรายการนี้</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $articleHistories->links('livewire.history.pagination', ['label' => 'หน้าประวัติบทความ']) }}
    </section>

    <section class="dis-data-table-shell" aria-labelledby="case-answer-history-title">
        <div class="dis-data-table-heading">
            <div>
                <p class="dis-panel-kicker">คำตอบเคส</p>
                <h2 id="case-answer-history-title">ประวัติตอบคำถามเคส</h2>
            </div>
            <p class="dis-data-table-hint">บันทึกเฉพาะคำตอบฉบับที่อนุมัติและการลบคำถาม</p>
        </div>

        <div class="dis-data-table-scroll" tabindex="0" aria-label="ตารางประวัติตอบคำถามเคส เลื่อนซ้ายขวาได้บนหน้าจอแคบ">
            <table class="dis-data-table dis-history-table">
                <caption class="dis-sr-only">ประวัติการอนุมัติคำตอบและลบคำถามเคส</caption>
                <thead>
                    <tr>
                        <th scope="col">วัน/เดือน/ปี และเวลา</th>
                        <th class="dis-history-table__subject-title" scope="col">หัวเรื่องคำถาม</th>
                        <th scope="col">Username</th>
                        <th scope="col">การกระทำ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($caseAnswerHistories as $history)
                        <tr wire:key="case-answer-history-{{ $history->id }}">
                            <td class="dis-history-table__date">{{ \App\Support\DateTimeDisplay::format($history->occurred_at) }}</td>
                            <th scope="row">{{ $history->subject ?: \App\Services\CaseAnswerHistoryRecorder::REDACTED_SUBJECT }}</th>
                            <td><code>{{ $history->username }}</code></td>
                            <td>{{ match ($history->action) {
                                'approved' => 'อนุมัติคำตอบ',
                                'deleted' => 'ลบคำถาม',
                                default => $history->action,
                            } }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="dis-data-table-empty">
                                    <strong>ยังไม่มีประวัติตอบคำถามเคส</strong>
                                    <span>เมื่อมีการอนุมัติคำตอบให้ผู้ถามอ่านได้ ระบบจะแสดงรายการนี้</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $caseAnswerHistories->links('livewire.history.pagination', ['label' => 'หน้าประวัติคำตอบเคส']) }}
    </section>

    <section class="dis-data-table-shell" aria-labelledby="news-history-title">
        <div class="dis-data-table-heading">
            <div>
                <p class="dis-panel-kicker">ข่าวประกาศ</p>
                <h2 id="news-history-title">ประวัติข่าวประกาศ</h2>
            </div>
            <p class="dis-data-table-hint">บันทึกเฉพาะการสร้างร่าง การบันทึกการแก้ไขร่าง และการเผยแพร่</p>
        </div>

        <div class="dis-data-table-scroll" tabindex="0" aria-label="ตารางประวัติข่าวประกาศ เลื่อนซ้ายขวาได้บนหน้าจอแคบ">
            <table class="dis-data-table dis-history-table">
                <caption class="dis-sr-only">ประวัติการสร้าง แก้ไข และเผยแพร่ข่าวประกาศ</caption>
                <thead>
                    <tr>
                        <th scope="col">วัน/เดือน/ปี และเวลา</th>
                        <th class="dis-history-table__news-title" scope="col">หัวเรื่องข่าวประกาศ</th>
                        <th scope="col">Username</th>
                        <th scope="col">การกระทำ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($newsHistories as $history)
                        <tr wire:key="news-history-{{ $history->id }}">
                            <td class="dis-history-table__date">{{ \App\Support\DateTimeDisplay::format($history->occurred_at) }}</td>
                            <th scope="row">{{ $history->title }}</th>
                            <td><code>{{ $history->username }}</code></td>
                            <td>{{ match ($history->action) {
                                'drafted' => 'สร้างฉบับร่าง',
                                'edited' => 'บันทึกการแก้ไขร่าง',
                                'published' => 'เผยแพร่',
                                'deleted' => 'ลบข่าวประกาศ',
                                default => $history->action,
                            } }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="dis-data-table-empty">
                                    <strong>ยังไม่มีประวัติข่าวประกาศ</strong>
                                    <span>เมื่อมีการสร้าง แก้ไข หรือเผยแพร่ข่าวสำเร็จ ระบบจะแสดงรายการนี้</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $newsHistories->links('livewire.history.pagination', ['label' => 'หน้าประวัติข่าวประกาศ']) }}
    </section>
</div>
