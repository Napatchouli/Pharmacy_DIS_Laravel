# Pharmacy DIS — Handoff

## Tickets #60/#62 — DIS knowledge graph via tags and question types — 2026-12-10

- Implemented the DIS-only `/graph` Livewire page and `KnowledgeGraphBuilder`: active DIS pharmacists can inspect closed/open non-deleted, non-redacted cases and current published, non-redacted article revisions. Nodes expose only labels, node types, relationships, and authorized detail links; case question/body, conversations, requester names, files, and `other_detail` are not included.
- Added the `article_question_types` migration/model/relation and multi-select type editor to article create/edit. Types and optional `other_detail` follow the existing draft/approval revision lifecycle and use the same catalog as cases; legacy articles without types remain valid.
- Added keyboard activation, direct case/article navigation, tag/type neighbor highlighting with clear/reset controls, pointer drag/pan, wheel zoom, responsive graph styling, and multi-lane node placement to prevent dense data from overlapping.
- Added feature coverage in `KnowledgeGraphFlowTest` and `ArticleQuestionTypeFlowTest` for publication boundaries, redaction/draft exclusion, role authorization, private-data omission, multi-type persistence, and `other` validation.

### Verification

- Focused graph/article type tests: **5 passed, 31 assertions** after the lane-layout, access-coverage, and `other_detail` leakage fixes.
- Full Laravel suite: **165 passed, 1,089 assertions**.
- Docker app image rebuilt with Vite production assets; app service restarted; migration `2026_12_10_000030_create_article_question_types_table` is applied.
- Browser smoke on `http://localhost:8080/graph` with synthetic DIS account/data: page loaded, tag and question-type clicks toggled highlight/`aria-pressed`, clear restored the overview, and case node redirected to `/cases/31`. The synthetic account was deleted after verification.

### Limitations

- Browser evidence used a simulated desktop viewport and existing synthetic runtime data; no physical-device or native screen-reader audit was run.
- Graph placement uses deterministic lanes rather than a physics layout; very large datasets may need a later layout/virtualization pass.

## UI follow-up — news editor, home carousel และ history pagination — 2026-12-10

- [Issue #58](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/58): แยก stacking context ของ Rich Text editor กับ file picker ใน `/news/create` เพื่อไม่ให้ toolbar/ตัวเลือกภาพปกซ้อนกัน และคง Livewire upload/validation เดิม
- ลบปุ่ม `dis-icon-button` Previous/Next จาก carousel บทความล่าสุดและข่าวประกาศเดือนนี้บน `/home`; dots, keyboard, autoplay และ reduced-motion ยังใช้ logic เดิม
- ปรับ pagination ของทั้งสามตาราง `/history` เป็น Bootstrap-like `pagination`/`page-item`/`page-link`; เลขหน้าเลือกได้โดยตรง, active/disabled/accessibility state ชัดเจน และยังแยก page name ของแต่ละตารางพร้อม `paginate(10)`

### Verification

- Full Laravel suite: **160 passed, 1,058 assertions**
- Focused carousel/history suite: **8 passed, 57 assertions**
- `php artisan view:cache`: passed; Docker app image rebuilt with Vite production build and app service restarted
- เพิ่ม regression coverage ใน `DashboardNewsTest` และ `ArticleHistoryFlowTest` สำหรับการไม่มี arrow buttons, page-item active state, การเลือกหน้าโดยตรง และการแยก pagination ของแต่ละตาราง
- Live browser QA ผ่านบน runtime app `localhost:8080`: `/news/create` editor → cover picker มี gap **18 px** ที่ viewport 390/1440, `isolation:isolate`, cover picker z-index 1 และไม่มี horizontal overflow; `/home` มี sticky nav top 0, ลำดับเมนูครบ 8 รายการ, arrow buttons 0, dots/keyboard/autoplay/reduced-motion ผ่าน และไม่มี overflow; `/history` ทุกตารางแสดง 10 rows, กด page 2 แยกอิสระได้, active/disabled/accessibility state ผ่าน และไม่มี overflow ที่ 390/1440
- Synthetic QA user/records ถูกลบหลังตรวจแล้ว (user/article/case/news history counts = 0); temp seed/cleanup scripts ถูกลบ
- Issue #58 ถูกปิดหลัง QA acceptance ครบถ้วน; comment QA: https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/58#issuecomment-7577615208

### Limitation

- ยังไม่มี real-device หรือ native screen-reader audit; browser evidence เป็น simulated viewport ผ่าน Playwright

## ปรับหน้าหลัก ตัวแนบไฟล์ การเผยแพร่ และประวัติ DIS — 2026-12-10

- [Issue #57](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/57): ย้ายทางลัดและลิงก์ Admin ขึ้นส่วนหัว `/home`; แทนการ์ดเดิมด้วยบทความเผยแพร่ล่าสุดไม่เกิน 9 ชิ้น (3 ใบเดสก์ท็อป / 1 ใบมือถือ) รองรับ autoplay วน, pause เมื่อ hover/focus, manual navigation และ reduced motion; คง Carousel ข่าว
- ใช้ file picker เดียวกับไฟล์ข้อความสำหรับไฟล์คำตอบ เคส บทความ ภาพปก และไฟล์ข่าว โดยคงสิทธิ์/ชนิด/ขนาด; เลือก แสดงชื่อ/ขนาด และถอดไฟล์ชั่วคราวได้
- หน้าสร้างบทความและข่าวมีปุ่มบันทึกร่างและอนุมัติพร้อมยืนยัน; การเผยแพร่จากหน้าสร้างบันทึกฉบับแรก สิทธิ์และประวัติโดยไม่ต้องสร้างร่างแยก
- ใช้ Quill ตอนสร้าง/แก้ข่าว เก็บ Markdown; ทั้ง 3 ตารางประวัติแบ่งหน้าอิสระ 10 รายการ; เพิ่มระยะหน้า `/news` และปรับไอคอนโล่คำเตือนเป็น 20 px
- Final image: Laravel **159 passed, 1,047 assertions**, Vite build, Blade cache ผ่าน; Chromium desktop/mobile ตรวจ autoplay และ reduced motion, การเผยแพร่จากหน้าสร้าง, ตัวหนา/ตัวเอียงหลัง reload, upload/remove, แบ่งหน้าครบทั้ง 3 ตาราง, ระยะและไอคอน ไม่มี horizontal overflow ในหน้าที่วัดบน 390 px
- Browser QA ใช้ SQLite ใน container แยกและลบทิ้ง; rebuild/restart เฉพาะ app เดิมและคง PostgreSQL/volumes ไม่ได้ deploy หรือทดสอบมือถือจริง/native screen reader; rich text จำกัดตามที่ Markdown รองรับ

## ย้ายหน้าหลักไป /home, Sticky Navbar และหัวตารางประวัติข่าว — 2026-12-10

- [Issue #56](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/56): ย้ายหน้าเดิมและข่าวรายเดือนไป `/home` พร้อมลิงก์และ redirect ภายใน; คงสิทธิ์และเงื่อนไข session เดิม ส่วน `/dashboard` คืน 404 โดยไม่ redirect เพื่อใช้กับ Dashboard ใหม่ในภายหลัง
- Navbar ติดขอบบนเมื่อเลื่อนหน้า: หน้าหลัก → แจ้งเตือน → ข่าวประกาศ → เคส → บทความ → ประวัติ (เฉพาะ DIS) → โปรไฟล์ → ออกจากระบบ; โลโก้ไม่ติดขอบบน
- จัดกึ่งกลางเฉพาะหัวคอลัมน์ “หัวเรื่องข่าวประกาศ” ที่ `/history` โดยไม่เปลี่ยนแนวข้อมูลในแถว
- ตรวจแล้ว: Laravel **157 passed, 1,022 assertions**, Vite build และ Blade cache ผ่าน; ทดสอบ Chromium บนแอปจริงแยกฐาน SQLite ที่ 1440/390 px ยืนยันลำดับเมนู, sticky top = 0 หลังเลื่อน, หัวเรื่องกึ่งกลางทั้งสามตาราง, เมนูแจ้งเตือนไม่ถูกตัดและปิดด้วย Escape, logout และ `/dashboard` = 404
- Rebuild/restart เฉพาะ app service; ไม่แก้ฐานข้อมูล PostgreSQL ที่ใช้ในโปรเจกต์ ไม่ได้ทดสอบอุปกรณ์จริงหรือ native screen reader และยังไม่ได้สร้าง Dashboard ใหม่

## T46 — Carousel ข่าวประกาศประจำเดือนบน Dashboard — 2026-12-06

ส่งมอบตาม [Issue #55](https://github.com/Napatchouli/Pharmacy_DIS_laravel/issues/55) ภายใต้ [Issue #49](https://github.com/Napatchouli/Pharmacy_DIS_laravel/issues/49)

### Scope delivered

- `/dashboard` query ข่าวที่ `status=published`, มี published revision, ไม่ถูกลบ และมี `first_published_at` อยู่ในเดือนปัจจุบันตาม `Asia/Bangkok`; เรียงข่าวล่าสุดก่อน และไม่เปลี่ยนเดือนเมื่อเผยแพร่ฉบับแก้ไข
- เพิ่ม section ข่าวประกาศเดือนนี้พร้อมภาพปก/placeholder, หัวเรื่อง, เนื้อหาตัดความยาว, เวลาไทย และลิงก์ไปยัง `/news/{id}` โดยคงสิทธิ์การอ่านข่าวและไฟล์แนบผ่าน route เดิม
- เพิ่ม carousel แบบ responsive: desktop แสดงสูงสุด 3 ใบ, mobile 1 ใบ; มีปุ่มก่อนหน้า/ถัดไป, position dots, keyboard Home/End/Arrow keys, pause เมื่อ hover/focus, autoplay ทุก 5 วินาทีเมื่อมีหน้าถัดไป และปิด autoplay เมื่อ `prefers-reduced-motion` เปิดอยู่
- เพิ่ม empty state พร้อมลิงก์ `/news` และไม่ทำซ้ำการ์ดเมื่อจำนวนข่าวน้อยกว่าจำนวนช่อง

### Verification

- `DashboardNewsTest`: **3 passed, 22 assertions** ครอบคลุมเดือน Bangkok ปัจจุบัน/ขอบเขตเดือน/เรียงล่าสุด, empty state และ controls ที่เข้าถึงได้เมื่อมีข่าวมากกว่า 3 รายการ
- Full Laravel suite: **156 passed, 1,015 assertions**
- `php artisan view:cache`: passed; `php -l` สำหรับ route/test: passed; app image rebuilt/restarted และ migrations อยู่ครบ
- Impeccable detector สำหรับ dashboard view/CSS: **ไม่มี findings**
- Browser smoke บน app จริง: dashboard แสดงข่าวปัจจุบันพร้อมเวลาไทยที่ desktop 1440px และ mobile 390px; ตรวจว่า 1 ข่าวไม่มี controls และการ์ดไม่หาย; บัญชีสังเคราะห์ถูกลบแล้ว (`exists=false`)

### Limitations

- การตรวจ browser ใช้ simulated viewport และข้อมูลข่าวสังเคราะห์ที่มีอยู่ใน runtime; ไม่ได้ทดสอบอุปกรณ์จริงหรือ native screen reader
- การนับ 0/<3/>3 และการทำงาน responsive/mobile controls ครบชุดอยู่ใน feature tests/DOM implementation; ยังไม่มี visual regression snapshot

## T45 — Permanent news deletion and restore redaction — 2026-12-06

Delivered against [Issue #54](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/54).

### Scope delivered

- Added `NewsDeletionManager`: active DIS pharmacists can permanently remove a news tombstone's revisions and attachments in one transaction; the read/index/show and attachment authorization paths therefore fail closed immediately.
- Added `news_deletion_files` retry evidence. Physical files are removed after the database commit; failed storage deletes remain retryable without retaining article content.
- Added the red `ลบข่าวประกาศนี้` Livewire action with server-side DIS authorization and a title-bearing `deleted` row in `/history`.
- Extended backup restore redaction to `News::news_deleted`: it verifies actor/history/deletion-evidence tables and every restored private file before deleting restored revisions/files. Any mismatch throws while `restore-status.json` remains blocked.

### Verification

- `NewsFlowTest` + `BackupFlowTest`: **24 passed, 163 assertions**.
- Full Laravel suite: **153 passed, 993 assertions**.
- `php artisan view:cache`: passed; app image rebuilt/restarted and migration `2026_12_06_000029_create_news_deletion_files_table` is applied.
- No browser fixture was created for T45; Livewire authorization/read-path tests and Blade cache validation cover the changed UI without leaving synthetic data in the shared volumes.

### Limitations

- No physical-device or native screen-reader run was performed; restore verification remains test/command-path validation against synthetic data.

## T44 — แก้ไขและเผยแพร่ข่าวประกาศฉบับใหม่ — 2026-12-06

ส่งมอบตาม [Issue #53](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/53) ภายใต้ [Issue #49](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/49)

### Scope delivered

- เภสัชกร DIS ที่ยังมีสิทธิ์แก้ข่าวของตนหรือทีมได้โดยสร้าง/แก้ฉบับร่างใหม่แยกจาก `published_revision_id`; สมาชิกยังเห็นฉบับเผยแพร่เดิมระหว่างรอการยืนยัน
- เมื่อเผยแพร่ฉบับใหม่ ระบบแทนที่ `published_revision_id` และคัดลอกภาพปก/ไฟล์แนบที่มีสิทธิ์ไปยัง revision ใหม่ เพื่อให้ลิงก์ไฟล์ฉบับเดิมถูกปฏิเสธและไฟล์ฉบับเผยแพร่ใหม่ใช้สิทธิ์ข่าวชุดเดียวกัน
- `first_published_at` ไม่เปลี่ยนเมื่อเผยแพร่ซ้ำ; หน้าอ่านแสดงเวลาเผยแพร่ครั้งแรกแยกจากเวลาอัปเดต revision ล่าสุด
- ป้องกัน stale revision และตรวจสิทธิ์ DIS/สถานะบัญชีทุก action; สมาชิกหรือ DIS ที่ถูกถอนสิทธิ์ไม่เห็น draft state หรือเปิดไฟล์ draft โดยตรง
- เพิ่มประวัติ `edited` และ `published` แยกเหตุการณ์ใน `/history` โดยไม่เปิดเผย body/path

### Verification

- `NewsFlowTest`: **11 passed, 83 assertions**
- Focused news/article/history/attachment/case regression: **29 passed, 203 assertions**
- Full Laravel suite: **151 passed, 959 assertions**
- `php artisan view:cache`: passed; app image rebuilt/restarted
- Browser smoke ด้วยข้อมูลสังเคราะห์: DIS บันทึก draft แล้วสมาชิกยังเห็นฉบับเดิม, เผยแพร่ฉบับใหม่แล้วสมาชิกเห็นฉบับใหม่, ลิงก์ไฟล์ draft ถูกปฏิเสธ และ mobile 390px ไม่มี horizontal overflow (`390=390`); fixture cleanup ยืนยัน `users=0`, `news=0`, `attachments=0`

### Limitations

- T44 คงภาพปก/ไฟล์แนบเดิมไว้ใน revision ใหม่; การอัปโหลด replacement files/cover และการลบ/กู้คืนข่าวอยู่ในขอบเขต ticket ถัดไป
- Browser validation ใช้ simulated viewport และข้อมูลสังเคราะห์; ยังไม่ได้ทดสอบอุปกรณ์จริงหรือ native screen reader

## T43 — สร้างร่าง เผยแพร่ครั้งแรก และอ่านข่าวประกาศ — 2026-12-06

ส่งมอบตาม [Issue #52](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/52) ภายใต้ [Issue #49](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/49)

### Scope delivered

- เพิ่มโมดูล `News`, `NewsRevision` และ `NewsHistory` พร้อมสถานะฉบับร่าง/เผยแพร่ครั้งแรกและเวลาเผยแพร่ครั้งแรกสำหรับงานต่อใน T44–T46
- `/news/create` ให้เภสัชกร DIS ที่ยังมีสิทธิ์สร้างร่าง โดยตรวจหัวเรื่อง เนื้อหา ภาพปก JPEG/PNG ขนาด **1200 × 675 px (16:9)** ไม่เกิน 2 MB และไฟล์แนบ PDF/JPEG/PNG สูงสุด 5 ไฟล์ ไม่เกิน 10 MB ต่อไฟล์ฝั่งเซิร์ฟเวอร์
- `/news` และ `/news/{id}` แสดงข่าวย้อนหลังแก่สมาชิกที่ล็อกอินรวม Admin ที่ไม่มี DIS เฉพาะฉบับเผยแพร่ เรียงจาก `first_published_at` ล่าสุดก่อน; DIS เห็นและแก้ไขร่างของทีมได้ พร้อมปุ่มบันทึกร่าง/เผยแพร่แยก
- ภาพปกและไฟล์แนบใช้ `AttachmentAccess` ตรวจสิทธิ์ทุกคำขอ และข่าวร่าง/ไฟล์ร่างไม่เปิดให้สมาชิกทั่วไป
- `/history` เพิ่มตารางประวัติข่าวประกาศ เฉพาะเภสัชกร DIS ที่ยังมีสิทธิ์ เก็บเฉพาะเวลา UTC ที่แสดงเป็นเวลาไทย หัวเรื่อง Username และการกระทำ โดยไม่เก็บ body/path ไฟล์
- เพิ่มลิงก์ข่าวประกาศใน navigation และ dashboard; ยังไม่รวมการแก้ฉบับเผยแพร่ การลบ/restore หรือ Carousel ซึ่งอยู่ใน T44–T46

### Verification

- `NewsFlowTest`: **7 passed, 48 assertions**
- Related article/history/attachment regression: **18 passed, 120 assertions**
- Full Laravel suite: **147 passed, 924 assertions**
- `php artisan view:cache`: passed; app image rebuilt/restarted and migrations `000025`–`000028` ran
- Browser smoke with synthetic non-patient data: `/news`, `/news/create`, `/news/{id}`, and `/history` checked at desktop and 390px mobile; form dimensions/limits, cover rendering, three history tables, and page content layout verified. Fixture cleanup confirmed `users=0`, `news=0`.

### Limitations

- Mobile navigation remains horizontally scrollable by the existing layout; no physical device/native screen-reader run was performed.
- T43 intentionally does not implement editing an already published revision, deletion/restore, or dashboard Carousel.

## T42 — Case Kanban for active DIS pharmacists — 2026-12-06

Delivered against [Issue #51](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/51).

### Scope delivered

- `/cases` now defaults active DIS pharmacists to a server-filtered Kanban with four status columns; the existing table view remains available through `view=table` and mode/filter query state is preserved in case links and back navigation.
- Kanban cards show only subject, status/priority, assignee, latest timestamp, and a case link. Deleted/redacted cases are excluded. Pending cases sort urgent-first then oldest; other columns sort latest updated first.
- Added per-column load-more controls and server-side authorization so non-DIS users remain in table view and revoked DIS users cannot load Kanban data.
- Added responsive layout rules for desktop/tablet/mobile widths without changing case status mutation or existing case workflow behavior.

### Verification

- `CaseKanbanFlowTest`: **4 passed, 26 assertions**.
- Focused case regression suites: **38 passed, 278 assertions**.
- Full Laravel suite: **140 passed, 876 assertions**.
- `php artisan view:cache`: passed; app image rebuilt and restarted.
- Browser smoke with a synthetic DIS fixture: four columns/cards and `view=kanban` toggle verified at 1536px; single-column mobile layout and no horizontal overflow verified at 390px. Fixture cleanup confirmed `cases=0`, `users=0`.
- Impeccable detector: no findings for the changed case component/view/CSS files.

### Limitations

- Browser validation used a simulated viewport and synthetic non-patient data; no physical-device or native screen-reader run was performed.
- Kanban is a read/navigation view only; drag-and-drop status changes are intentionally not included in T42.

## T41 — ปรับปุ่ม แนบไฟล์ข้อความ และหัวตารางประวัติ — 2026-12-06

ส่งมอบตาม [Issue #50](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/50) ภายใต้ [Issue #49](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/49)

- ปุ่มลบบทความและลบคำถามเป็นแดงทึบพร้อมไอคอนถังขยะ ปุ่มปิดเคสเป็นเขียวทึบพร้อมไอคอน check-circle คงข้อความยืนยัน สิทธิ์ และการเปลี่ยนสถานะเดิม
- ช่องแนบข้อความใช้ตัวเลือกไฟล์แบบ native มีไอคอน โฟกัสคีย์บอร์ด รายชื่อ/ขนาดไฟล์ และใช้ Livewire เอาไฟล์ชั่วคราวออกทีละรายการก่อนส่ง คงชนิด ขนาด จำนวน และสิทธิ์ของไฟล์เดิม แยก CSS หัวข้อความออกจากรายการไฟล์เพื่อไม่ให้หน้าล้นบนมือถือ
- หัวทั้งสองตารางประวัติเข้มทึบ ตัวอักษรขาว จัดกึ่งกลางหัวเรื่องบทความและหัวเรื่องคำถาม; บนมือถือเลื่อนเฉพาะในตาราง
- ตรวจ build และ Blade cache ผ่าน; Laravel full suite **136 passed, 849 assertions** รวม regression ที่ยืนยันว่าไฟล์ที่เอาออกก่อนส่งไม่ถูกจัดเก็บ
- Chromium บนแอปจริงที่ความกว้าง 1280/390 px ตรวจปุ่ม สี ไอคอน การยกเลิก confirm การปิดเคส การเลือกไฟล์ด้วยคีย์บอร์ด การเอาออก/ส่งไฟล์และการเลื่อนตารางโดยไม่ล้นทั้งหน้า ใช้ข้อมูลสมมติและล้างบัญชี เคส บทความกับไฟล์ทดสอบแล้ว ไม่ลบ volumes
- ไม่ได้ทดสอบมือถือจริงหรือ screen reader แบบ native; ไม่รวมงาน T42–T46

## T40 — กู้ชุดสำรองโดยไม่คืนเคสที่ลบ — 2026-12-06

T40 ส่งมอบตาม [Issue #48](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/48): restore ใช้ redaction ledger ภายนอกที่อาจใหม่กว่าชุดสำรอง และ reapply หลักฐาน case_deleted ก่อนสร้างสถานะพร้อมใช้งาน

### Scope delivered

- [BackupManager.php](./app/Services/BackupManager.php) รองรับ ConsultationCase field case_deleted โดย lock เคสที่กู้คืน ลบ messages, answer revisions/references, attachments, notifications, assignment events, question types และ case-tag links
- คง tombstone เคส status=deleted, placeholder ใน subject/question/context และ redaction record เดิม; ลบไฟล์จาก target storage หลังตรวจ local disk/path และยืนยันว่าทุกไฟล์อยู่ใน storage manifest
- scrub หัวเรื่องทุกแถวของ case_answer_histories, สร้างหรือทำให้เหลือ deletion row เดียวด้วย username จาก users ที่กู้คืน และไม่สร้าง answer revision ปลอม; บันทึก case_deletion_files ที่ถูกลบแล้ว
- reapply fail-closed เมื่อ actor/history/deletion-evidence table, target row, storage manifest หรือ path/disk ไม่ยืนยันได้; restore-status.json จะยังเป็น blocked และ open_for_users=false จนกว่าทุกขั้นจะผ่าน
- อัปเดต [backup-restore.md](./docs/backup-restore.md) ระบุลำดับ reapply และเงื่อนไขไม่เปิดระบบ

### Verification

- BackupFlowTest: **11 passed, 46 assertions** รวม restore case deletion พร้อมไฟล์/ประวัติ และ missing manifest ที่ rollback
- Full wsl -d Ubuntu -- docker compose exec -T app php artisan test: **135 passed, 841 assertions**
- php artisan view:cache: ผ่าน; migrations ถึง 2026_12_06_000024_create_case_deletion_files_table เป็น Ran
- docker compose build app, docker compose up -d app, HTTP /login status 200 และ app/DB containers healthy/up
- ทดสอบด้วย SQLite restore target, synthetic data และ temporary storage เท่านั้น ไม่ restore หรือแก้ PostgreSQL/storage named volumes ของ runtime หลัก

### Limitations

- ยังไม่ได้ทดสอบ pg_dump/pg_restore กับ PostgreSQL environment แยกจริงหรือ physical device/native screen-reader
- ยังไม่มีปุ่มเปิดระบบ restore อัตโนมัติ; operator ต้องตรวจ restore-status.json ก่อนเปิดใช้งานตาม runbook

## T39 — ลบคำถามทั้งเคสและบันทึกประวัติ — 2026-12-06

T39 ส่งมอบตาม [Issue #47](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/47): เภสัชกร DIS ที่ active ใช้ **ลบคำถามนี้** เพื่อลบข้อมูลธุรกิจทั้งเคสใน transaction เดียว เก็บ tombstone/evidence ที่ไม่มีเนื้อหาเดิม และบันทึกเหตุการณ์ในประวัติตอบคำถามเคส

### Scope delivered

- เพิ่ม [CaseDeletionManager.php](./app/Services/CaseDeletionManager.php) เป็น server-side seam ที่ตรวจ active DIS ซ้ำทุกครั้ง, lock เคส, ทำ deletion idempotent และคง consultation_cases.status=deleted กับ redaction evidence case_deleted เพื่อให้ URL เดิมตอบ 404
- ลบหัวเรื่อง/คำถาม/บริบท, บทสนทนา, answer revisions/references, attachments, notifications, assignment events, question types และ case-tag links; คง user accounts, shared keyword tags, article data และ audit rows ที่จำเป็น
- เก็บ path/disk ของไฟล์ใน case_deletion_files ก่อนลบแถว attachment และ retry ไฟล์ที่ลบจาก storage ไม่สำเร็จเมื่อมีการเรียกซ้ำ โดยไม่เก็บเนื้อหาไฟล์
- เพิ่ม CaseAnswerHistoryRecorder::recordDeletion() ให้ scrub หัวเรื่องเดิมเป็น **เคสที่ปกปิดแล้ว** และเพิ่มหนึ่งแถว ลบคำถาม พร้อม username จริง/เวลาไทยที่หน้า /history; กรณีไม่มีคำตอบไม่สร้าง revision ปลอม และการเรียกซ้ำไม่เพิ่มแถว
- เปลี่ยนปุ่มหน้า /cases/{id} เป็น **ลบคำถามนี้** พร้อม confirmation, icon และ success toast/redirect ที่คง search/status/question type จาก URL เดิม; คง redactCase() สำหรับ legacy redaction ที่มีอยู่แล้ว
- เพิ่ม migration ให้ answer_revision_id ใน history เป็น nullable สำหรับ deletion row และสร้างตาราง evidence การลบไฟล์

### Verification

- CaseDeletionFlowTest: **4 passed, 44 assertions** ครอบคลุมข้อมูลธุรกิจ/แท็ก/ไฟล์, เคสไม่มีคำตอบ, authorization, 404, history และ retry storage
- Related case/redaction/history/reference/tag/question-type suites: **39 passed, 267 assertions**
- Full wsl -d Ubuntu -- docker compose exec -T app php artisan test: **133 passed, 820 assertions**
- php artisan view:cache: ผ่าน; migrations 000023 และ 000024 แสดงสถานะ Ran; docker compose build app และ docker compose up -d app ผ่าน
- ทดสอบด้วย Storage::fake('local') และฐานข้อมูล test เท่านั้น ไม่ลบเคสหรือไฟล์จาก PostgreSQL/storage named volumes ที่ใช้งานจริง

### Limitations

- การ replay tombstone case_deleted ส่งมอบใน T40 แล้ว; ข้อจำกัดปัจจุบันคือยังไม่มี pg_dump/pg_restore drill กับ PostgreSQL environment แยกจริง
- ยังไม่มี physical-device/native screen-reader audit; UI ยืนยันผ่าน Blade/Livewire regression และ local runtime

## T38 — นำเคสที่ปกปิดเดิมออกจากทุกช่องทางอ่าน — 2026-12-06

T38 ปรับ visibility ของเคสที่ถูกปกปิดทั้งเคสตาม [Issue #46](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/46) โดยคงข้อมูลและ redaction ledger เดิมไว้ ไม่ล้างฐานข้อมูลย้อนหลัง

### Scope delivered

- `/cases` และการค้นหาเคสกรอง `consultation_cases.redacted_at IS NULL` ก่อนโหลดรายการหรือผลค้นหา
- direct `/cases/{id}` ตรวจ `redacted_at` ใน authorization gate ทำให้ทั้งผู้ถามและเภสัชกร DIS ได้ `403` เมื่อเปิดเคสปกปิดเดิม
- ช่องทาง tag search และ notification/notification menu มีตัวกรองเคสปกปิดอยู่แล้วและถูกรวมใน regression coverage; ไม่เปลี่ยนการปกปิดเฉพาะข้อความ คำตอบ หรือไฟล์
- ไม่มีการลบแถวเคส ไม่มีการสร้าง deletion event และไม่เปลี่ยน RedactionManager/ledger

### Verification

- Focused suites (redaction, case flow, tag search, notifications): **39 passed, 219 assertions**
- Full `wsl -d Ubuntu -- docker compose exec -T app php artisan test`: **129 passed, 776 assertions**
- `php artisan view:cache`: ผ่าน; app และ PostgreSQL containers ทำงานที่ `localhost:8080`/`55433`
- Browser smoke ด้วยบัญชี DIS สังเคราะห์ชั่วคราว (ล้างแล้ว): `/cases` ไม่แสดง placeholder, ค้นหา `[ข้อมูลถูกปกปิด]` ได้ `0 เคส`, direct `/cases/21` ได้ `403`, `/notifications` ไม่แสดงรายการปกปิด
- ก่อน/หลัง smoke ตรวจฐานข้อมูลยังมีเคสปกปิดเดิมอยู่ (ไม่ลบย้อนหลัง); บัญชี `t38_dis_smoke` ถูกลบและตรวจ `remaining = 0`

### Limitations

- ยังไม่มี physical-device/native screen-reader audit; browser smoke เป็น local viewport/accessibility snapshot

## T37 — สีป้ายสถานะและความเร่งด่วนของเคส — 2026-12-06

T37 ปรับ badge บนรายการเคสและหน้ารายละเอียดตาม [Issue #45](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/45) โดยคงข้อความสถานะไว้เป็นหลักและใช้สีเป็นตัวช่วยแยกประเภท

### Scope delivered

- รายการ `/cases` ใช้ semantic classes แยก `pending`, `in_progress`, `answered`, `closed` และ `urgent`/`normal`; สีถูกจำกัดอยู่ใต้ `.dis-case-list` เพื่อไม่กระทบ badge หน้าอื่น
- หน้ารายละเอียด `/cases/{id}` ทำให้ status และ answer-version badge เป็นพื้นขาว ตัวอักษรดำ ขอบเทา และน้ำหนักตัวอักษร 700 เพื่อให้อ่านง่ายบนพื้นหลังทุกสถานะ
- เพิ่ม focused regression test ที่ตรวจทั้ง class และ label สำหรับทุกสถานะ/ความเร่งด่วน โดยไม่เปลี่ยน authorization หรือ workflow ของเคส

### Verification

- `CaseBadgeStyleTest` + `CaseFlowTest` + `CaseReadingUxTest`: **19 passed, 112 assertions**
- Full `wsl -d Ubuntu -- docker compose exec -T app php artisan test`: **129 passed, 779 assertions**
- `php artisan view:cache`: ผ่าน; app container และ PostgreSQL container ยัง healthy/up ที่ `localhost:8080`/`55433`
- Browser smoke บน runtime จริง: `/cases` ที่ `390×844` ไม่มี horizontal overflow (`scrollWidth 375 = clientWidth 375`); `/cases/43` ที่ `390×844` และ `1280×900` ตรวจ status/answer-version badge ได้ `background rgb(255,255,255)`, `color rgb(17,24,39)`, `border rgb(215,218,221)`, `fontWeight 700`
- บัญชี DIS สังเคราะห์ `t37_dis_smoke` ถูกลบแล้วและตรวจ `remaining = 0`; ไม่ได้ reset หรือลบ PostgreSQL/storage named volumes

### Limitations

- ยังไม่มี physical-device/native screen-reader audit; mobile evidence เป็น browser viewport และ accessibility snapshot บน local runtime
- รายการจริงใน browser มีข้อมูลสถานะที่มีอยู่ในฐานข้อมูล ณ เวลาทดสอบ ส่วน pending/in-progress ทุกค่าได้รับการยืนยันด้วย focused feature test

## T36 — ตรวจรับรวม Issue #37 — 2026-12-06

T36 ตรวจรับการทำงานร่วมกันของ T31–T35 บน runtime จริงด้วยข้อมูลสังเคราะห์ และปิด [Issue #43](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/43) แล้ว

### Evidence

- Full `wsl -d Ubuntu -- docker compose exec -T app php artisan test`: **128 passed, 767 assertions**
- `php artisan view:cache` และ `php artisan migrate:status`: ผ่าน; migrations ทั้งหมดถึง `2026_12_06_000022_create_case_answer_histories_table` และ app/DB containers ยัง healthy/up ที่ `localhost:8080`/`55433`
- Browser smoke บน runtime จริงด้วยบัญชี DIS สังเคราะห์ชั่วคราว (ล้างแล้ว): desktop `1280×900` ตรวจ `/articles`, `/history`, `/notifications`, direct link บทความ `deleted`/`withdrawn` ได้ `403`; ปุ่ม **เปิดเคส** มี Heroicon พื้นทึบและ Enter จาก keyboard นำทางไปเคสพร้อม toast
- Mobile viewport `390×844`: `/history`, `/notifications` และเมนูแจ้งเตือนไม่มี horizontal overflow; title ในเมนูใช้ `overflow:hidden` + `text-overflow:ellipsis` (`scrollWidth 465` ภายในกล่องกว้าง `292.8`)
- Feature matrix ครอบคลุม DIS, member, Admin-no-DIS, role revocation/suspension, recipient isolation, direct URL/Livewire loading, article deletion/legacy withdrawal, history event rules, restore tombstone, notification authorization และ UTC→Asia/Bangkok cross-midnight (`2026-12-05 18:30 UTC` → `06/12/2026 01:30`)
- Fixture cleanup ตรวจซ้ำแล้ว `t36_dis_smoke` และ notification ของ fixture เหลือ `0`; PostgreSQL/storage named volumes ไม่ได้ reset หรือลบ

### Limitations

- ยังไม่มี physical-device/native screen-reader audit; mobile evidence เป็น browser viewport และ accessibility snapshot บน local runtime
- การตรวจผู้ใช้ทั่วไป/Admin-no-DIS/ถอนสิทธิ์/ระงับใช้ feature/API/Livewire tests เป็นหลัก ส่วน manual browser smoke ใช้บัญชี DIS สังเคราะห์หนึ่งบัญชี
- T37–T40 เรื่องลบทั้งเคสและ restore replay เป็นงานต่อเนื่องแยกจาก T36 และยังไม่ถูกรวมในผลตรวจนี้

## T35 — หัวเรื่องเคสในแจ้งเตือน — 2026-12-06

T35 implementation เสร็จใน working tree และปิด [Issue #42](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/42) แล้ว

### Scope delivered

- Navbar notification menu และหน้า `/notifications` อ่านหัวเรื่องเคสปัจจุบันหลังผ่าน `visibleTo()`/active-session authorization; ไม่คัดลอกหัวเรื่องลง `case_notifications`
- ใช้หัวเรื่องเป็นข้อความหลัก และ event label เป็นข้อความรอง; menu จำกัดหัวเรื่องยาวด้วย ellipsis ส่วนหน้าเต็มรองรับการตัดบรรทัดโดยไม่ล้นจอ
- ปุ่ม **เปิดเคส** บนหน้า `/notifications` ใช้ไอคอน Heroicon และพื้นทึบ พร้อมคง keyboard button, read-state และ server-resolved authorization เดิม
- Eager-load เฉพาะ `id`, `subject`, `redacted_at`; ไม่โหลด question/context/messages/answer body และ `visibleTo()` ยังคงกันผู้รับอื่น, role revocation และเคสที่ปกปิด

### Verification

- T35 focused notification suite: **17 passed, 79 assertions**
- Case/redaction/notification/article-history/T34 regression: **43 passed, 238 assertions**
- Full `docker compose exec -T app php artisan test`: **128 passed, 767 assertions**
- `php artisan view:cache`, `docker compose build app` และ `docker compose up -d app`: ผ่าน; PostgreSQL/storage volumes เดิมยังถูกใช้ต่อ

### Limitations

- ยังไม่ได้ทำ browser/device smoke ใหม่เฉพาะ T35; ตรวจผ่าน Livewire feature tests, Blade cache และ container runtime
- ไม่ได้เพิ่ม notification backfill หรือเปลี่ยน schema `case_notifications`; T36 รวมตรวจรับยังเหลือตาม dependency

## T34 — ประวัติการอนุมัติคำตอบเคส — 2026-12-06

T34 implementation เสร็จและปิด [Issue #41](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/41) แล้ว

### Scope delivered

- เพิ่ม `case_answer_histories` สำหรับเก็บเฉพาะ revision ที่อนุมัติสำเร็จและเปิดให้ผู้ถามอ่านได้ พร้อมวันเวลา, case/revision id, username snapshot และผู้อนุมัติจริง
- ไม่บันทึกร่าง ข้อความสนทนา คำขอล้มเหลว หรือเหตุการณ์ก่อน migration เปิดใช้; การบันทึกอยู่ใน transaction เดียวกับ `approveAnswer()`
- เพิ่มตาราง **ประวัติตอบคำถามเคส** ใน `/history` โดยไม่โหลด body คำถาม/คำตอบหรือไฟล์แนบลง log
- เมื่อปกปิดทั้งเคส scrub subject ของทุกแถวเป็น `เคสที่ปกปิดแล้ว`; หน้า `/history` ยังคงตรวจ active DIS ซ้ำทุก render/Livewire request

### Verification

- T34 focused: **3 passed, 21 assertions**
- Case/redaction/notification/article-history/T34 regression: **31 passed, 177 assertions**
- Full `docker compose exec -T app php artisan test`: **126 passed, 754 assertions**
- `php artisan view:cache`, migration `2026_12_06_000022_create_case_answer_histories_table`, `docker compose build app` และ `docker compose up -d app`: ผ่าน; PostgreSQL/storage volumes เดิมยังถูกใช้ต่อ

### Limitations

- ยังไม่ได้ทำ browser/device smoke ใหม่สำหรับตารางประวัติคำตอบเคส
- ไม่มี backfill เหตุการณ์ approval ก่อนเปิดใช้ประวัติ; T35 notification title ถูกส่งมอบต่อแล้ว และ T36 รวมตรวจรับยังเหลือตาม dependency

## T33 — ประวัติบทความ — 2026-12-06

T33 implementation เสร็จและปิด [Issue #40](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/40) แล้ว

### Scope delivered

- เพิ่ม `article_histories` พร้อม snapshot ของวันเวลา, article id, username, action และหัวเรื่อง โดยไม่เก็บ body, คำถาม/คำตอบ หรือไฟล์
- บันทึกเฉพาะการเปลี่ยนแปลงที่สำเร็จจากการสร้างฉบับร่าง, บันทึกฉบับแก้ไข และอนุมัติเผยแพร่; การลบสร้างแถว `ลบ` แบบ idempotent
- เมื่อลบบทความ scrub หัวเรื่องของเหตุการณ์เดิมและเหตุการณ์ลบเป็น `บทความที่ลบแล้ว` ทำให้ชื่อเดิมไม่เหลือใน payload ประวัติ
- เพิ่มหน้า `/history` และเมนู `ประวัติ` เฉพาะ active DIS; component ตรวจสิทธิ์ซ้ำทุก render/Livewire request และปฏิเสธ member/Admin-no-DIS/บัญชีที่ถูกระงับฝั่งเซิร์ฟเวอร์

### Verification

- T33 focused: **3 passed, 13 assertions**
- Article/backup regression: **26 passed, 148 assertions**
- Full `docker compose exec -T app php artisan test`: **123 passed, 733 assertions**
- `php artisan view:cache`, migration `2026_12_06_000021_create_article_histories_table`, `docker compose build app` และ `docker compose up -d app`: ผ่าน; PostgreSQL/storage volumes เดิมยังถูกใช้ต่อ

### Limitations

- ยังไม่ได้ทำ browser/device smoke ใหม่สำหรับหน้า `/history`; ตรวจผ่าน Livewire feature tests, Blade cache และ container runtime
- ประวัติตอบคำถามเคสถูกส่งมอบต่อใน T34 แล้ว; ไม่มี backfill เหตุการณ์ก่อนเปิดใช้ประวัติ

## T32 — ลบบทความแทนถอนเผยแพร่ — 2026-12-06

T32 implementation เสร็จและปิด [Issue #39](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/39) แล้ว

### Scope delivered

- เปลี่ยนคำสั่งฝั่ง DIS เป็น **ลบบทความนี้** พร้อม confirmation และ server-side authorization; การเรียกซ้ำเป็น idempotent และไม่สร้างหลักฐานซ้ำ
- เพิ่ม [ArticleDeletionManager.php](./app/Services/ArticleDeletionManager.php) ให้ลบฉบับ อ้างอิง pivot แท็ก และแถวไฟล์/ลบไฟล์จัดเก็บ โดยเหลือ article tombstone สถานะ `deleted` และ redaction evidence ขั้นต่ำ `article_deleted`
- บล็อกบทความที่ลบแล้วและบทความ `withdrawn` เดิมจากรายการ ค้นหา แท็ก ลิงก์ตรง และ protected attachment แม้ผู้เปิดเป็นเภสัชกร DIS
- ปรับ [BackupManager.php](./app/Services/BackupManager.php) ให้ restore เก่าบังคับใช้ article deletion tombstone ก่อนเปิดระบบผู้ใช้

### Verification

- T32 focused: **17 passed, 87 assertions**
- Related article/attachment/redaction/tag/case/notification regression: **42 passed, 249 assertions**
- Full `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **120 passed, 720 assertions**
- `docker compose build app`, `docker compose up -d app` และ `php artisan view:cache`: ผ่าน; PostgreSQL/storage volumes ไม่ถูก reset

### Limitations

- ยังไม่ได้ทำ browser/device smoke ใหม่สำหรับ T32; หลักฐานรอบนี้เป็น feature tests, restore-unit coverage, Blade cache และ runtime container
- ไม่ได้ bulk purge บทความ `withdrawn` เดิม; เปลี่ยนเฉพาะ authorization/visibility ตามข้อกำหนด และคง dirty-tree changes อื่นไว้

## T31 — แสดงเวลาไทยทั้งระบบ — 2026-12-06

T31 เสร็จและปิด [Issue #38](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/38) แล้ว

### Scope delivered

- เพิ่ม [DateTimeDisplay.php](./app/Support/DateTimeDisplay.php) เป็น formatter กลางที่แปลงค่าที่จัดเก็บเป็น UTC ไปแสดง `Asia/Bangkok` ในรูปแบบ `dd/MM/yyyy HH:mm` แบบ ค.ศ. และ 24 ชั่วโมง
- ใช้ formatter กับวันเวลาที่ผู้ใช้เห็นในรายการ/รายละเอียดบทความ เคส บทสนทนา แท็ก หน้าแจ้งเตือน และ payload `display_time` ของ Navbar notification menu
- คง `config('app.timezone')` เป็น UTC เพื่อไม่เปลี่ยนการสร้างหรือจัดเก็บ timestamp; ชื่อไฟล์ backup และการ normalize redaction ledger ยังคงเป็นข้อมูลระบบ ไม่ใช่การแสดงผลผู้ใช้
- ปรับ regression ที่คาดเวลา UTC ใน [CaseAttributionTest.php](./tests/Feature/CaseAttributionTest.php) และเพิ่มการตรวจตัวอย่างข้ามวันใน [DateTimeDisplayTest.php](./tests/Unit/DateTimeDisplayTest.php) กับ [NotificationMenuFlowTest.php](./tests/Feature/NotificationMenuFlowTest.php)

### Verification

- `docker compose build app` และ `docker compose up -d app`: ผ่าน; app ทำงานที่ `localhost:8080`, PostgreSQL healthy ที่ host port `55433`
- named volumes `pharmacy_dis_storage` และ `pharmacy_dis_pgdata` ยังคงเดิม ไม่ reset/recreate
- focused T31 suite: **11 passed, 58 assertions**; `php artisan view:cache`: ผ่าน
- full `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **118 passed, 697 assertions** หลังปรับ [AuthFlowTest.php](./tests/Feature/AuthFlowTest.php) ให้ตรวจข้อความปัจจุบัน `สมัครเพื่อเข้าใช้งาน` ของหน้า register และ `ยินดีต้อนรับ` ของหน้า login
- ตรวจตัวอย่าง `2026-12-05 18:30 UTC` แสดงเป็น `06/12/2026 01:30` และค่า input ไม่ถูก mutate

### Limitations

- ยังไม่ได้ทำ browser/device smoke ใหม่สำหรับ T31; verification ครอบคลุม feature/unit tests, Blade cache และ runtime container และไม่แก้ trailing whitespace เดิมใน `.taste-skill/direction.json`

## ลบบทความ ประวัติการทำงาน แจ้งเตือน และเวลาไทย — ข้อกำหนดยืนยันแล้ว

- แตกและตรวจ sub-issues/dependencies บน GitHub แล้ว: [T31 #38 เวลาไทย](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/38), [T32 #39 ลบบทความ](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/39), [T33 #40 ประวัติบทความ](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/40), [T34 #41 ประวัติคำตอบเคส](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/41) และ [T35 #42 หัวเรื่องแจ้งเตือน](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/42) ปิดแล้ว; [T36 #43 ตรวจรับรวม](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/43) เริ่มได้ตาม dependency

- ผู้ใช้ยืนยัน Q1–Q8 ใน [Issue #37](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/37) ดู [ข้อกำหนดและเกณฑ์ตรวจรับ](./docs/article-deletion-and-history.md) และ [เหตุผลที่คงหลักฐานการลบ](./docs/adr/0001-article-deletion-preserves-restore-evidence.md)
- ตรวจเทียบข้อกำหนดกับพฤติกรรมเดิมและเชื่อมจาก SPEC/doc แล้ว รอบนี้เป็นงานออกแบบเท่านั้น ไม่เปลี่ยนแอป runtime ฐานข้อมูล หรือ volumes และไม่รันทดสอบแอป
- เมื่อเริ่มพัฒนา ให้ตรวจ Git/runtime และ Issue สดก่อน รักษา dirty tree และไม่ล้างบทความถอนเดิมแบบกลุ่มโดยไม่มีการยืนยันแยก

## Case reading UX — approved design — 2026-12-05

- แตก implementation tickets แล้ว: [T27 #33](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/33) actions/ย้อนกลับ, [T28 #34](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/34) sections/urgency/popover, [T29 #35](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/35) attribution และ [T30 #36](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/36) integration acceptance ปิดแล้วหลัง implementation/verification; ทั้งหมดเป็น sub-issue ของ parent [#32](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/32) ซึ่งยัง OPEN

- ผู้ใช้ยืนยัน Q1–Q7 แล้ว บันทึกข้อกำหนดและเกณฑ์ตรวจรับใน [case-reading-ux.md](./docs/case-reading-ux.md) และเผยแพร่ [Issue #32](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/32) พร้อม label ready-for-agent; ยัง OPEN
- เชื่อมเอกสารจาก SPEC/doc และเพิ่มนิยามการปกปิดข้อมูลเคส ผู้ตอบ และเวลาที่ตอบใน CONTEXT โดย “ซ่อนเคส” เป็นการเปลี่ยนชื่อปุ่มของ redaction เดิม ไม่เพิ่ม restore
- ตรวจโค้ด show/index/RedactionManager เทียบข้อกำหนดแล้ว; ไม่มีการแก้ application code, runtime, database, accounts หรือ volumes ในรอบออกแบบนี้ และไม่อ้างว่า implementation ผ่านทดสอบ
- ขั้นถัดไปเมื่อผู้ใช้สั่งเริ่มพัฒนา T29/T30: รักษา dirty tree, authorization, revisions, attachments และ audit เดิม พร้อม browser/test evidence ก่อนปิด Issue

## T29 — ผู้ตอบและเวลาอนุมัติล่าสุดในรายการเคส — 2026-12-05

T29 implementation เสร็จและปิด [Issue #35](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/35) หลังตรวจ focused regression และขอบเขตสิทธิ์ครบตาม ticket

### Scope delivered

- เพิ่ม relation `visibleApprovedAnswerRevisions` ที่กรองเฉพาะ revision ที่อนุมัติและยังไม่ถูกปกปิด เรียงตาม `approved_at`/`id` เพื่อเลือกผู้ตอบและเวลาที่อนุมัติล่าสุดจริง ไม่ผูกกับ assignee, message ล่าสุด หรือ draft
- รายการเคสทั้ง requester และทีม DIS แสดง `ผู้ถาม`, เวลาส่งเดิม, `ผู้ตอบ`, เวลา `approved_at`; ถ้าไม่มี approved revision แสดง `ยังไม่มีคำตอบ`
- Eager-load เฉพาะ `id`, foreign keys, `author_id`, `approved_at` และชื่อที่แสดง ไม่โหลด answer body/draft body ที่ไม่จำเป็น และคง requester/DIS/Admin-no-DIS, redaction, role revocation และ suspension guards เดิม
- เพิ่ม [CaseAttributionTest.php](./tests/Feature/CaseAttributionTest.php) ครอบคลุมหลาย revision, draft ใหม่กว่า, redacted revision, no-answer, eager-load และ requester isolation

### Verification

- `php artisan test tests/Feature/CaseAttributionTest.php tests/Feature/CaseFlowTest.php tests/Feature/CaseReadingUxTest.php`: **20 passed, 121 assertions**
- `php artisan view:cache`, `php -l app/Livewire/Cases/Index.php`, `php -l app/Models/ConsultationCase.php`, Docker rebuild/up และ Vite production build: ผ่าน
- Full suite หลังรวม T29/T30: **114 passed, 1 failed, 691 assertions**; failure เดิม `AuthFlowTest::test_auth_pages_are_available` คาดข้อความ login `ยินดีต้อนรับกลับ` แต่ view ปัจจุบันใช้ `ยินดีต้อนรับ` ไม่เกี่ยวกับ T29/T30

## T30 — ตรวจรับรวม Case reading UX และ regression — 2026-12-05

T30 integration acceptance เสร็จและปิด [Issue #36](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/36) หลัง T27–T29 และตรวจเส้นทางจริงครบใน local runtime

### Verification evidence

- Authenticated DIS desktop flow: list → notification toggle → notification item → case detail; notification ถูก mark-read และนำทางด้วย server-resolved route, pending urgent มี action `รับงาน/ปิดเคส/ย้อนกลับ/ซ่อนเคส` พร้อม icon, รับงานและปิดเคสแสดง success toast และเปลี่ยนสถานะจริง
- Case detail ตรวจ heading grouping `คำถาม/คำตอบหลัก/แหล่งอ้างอิง`, urgency สีเขียว/แดง, answer/reference/attachment, no-answer, draft-after-approved (`ฉบับที่ 1 · มีร่างใหม่`), redacted state และไม่มี assignment-history section บนหน้า
- Popover ตรวจ hover, keyboard focus, tap/click, Escape คืน focus และ outside click; mobile viewport 390×844 ไม่มี horizontal overflow และ panel/sections อยู่ใน viewport
- Authenticated requester desktop/mobile flow ตรวจ requester isolation, แสดงเฉพาะ approved answer (ไม่แสดง draft), notification answer → detail, ปุ่มเขียน/ซ่อนของ DIS ไม่ปรากฏ และ redacted case ไม่มีการส่งข้อความ/เปิดไฟล์เดิม
- Existing feature matrix ครอบคลุม Admin-no-DIS, requester isolation, revoked/suspended accounts, tampered IDs, redaction, attachment access, stale writes, notification scope และ session invalidation; full suite ผลตาม T29 ด้านบน
- สร้าง fixture สังเคราะห์หลายสถานะชั่วคราวตาม authorization แล้วลบทั้งหมด: `users=0`, `cases=0`, `notifications=0`; ไฟล์แนบและไดเรกทอรี `t30-qa` ใน storage volume ถูกลบ, named PostgreSQL/storage volumes ไม่ถูก reset/ลบ

### Remaining limitation

- ยังไม่มี physical-device/native screen-reader audit; หลักฐาน accessibility ใช้ browser accessibility snapshot และ desktop/mobile viewport ใน local runtime
- Full suite มี failure เดิมของข้อความหัวข้อ login ตามที่ระบุ ไม่เกี่ยวกับ scope T30 และไม่ทำให้ case/notification/redaction regression ล้มเหลว

## T28 — Case reading sections, urgency headings และข้อมูลเคส popover — 2026-12-05

T28 implementation เสร็จใน working tree และอัปเดต [Issue #34](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/34) พร้อมหลักฐานด้านล่าง; ไม่เปลี่ยน server authorization, revisions, attachments, redaction หรือ audit/event history

### Scope delivered

- จัดลำดับหน้า `/cases/{id}` เป็น `คำถาม → คำตอบ → แหล่งอ้างอิง → ประเภทคำถาม/Keyword tags → บทสนทนา` พร้อม empty states ที่ชัดเจน และนำส่วนแสดงประวัติการรับงานออกจากหน้า (ข้อมูล audit/events ยังอยู่ใน backend)
- ทำ heading ของคำถาม/คำตอบ/แหล่งอ้างอิงเป็นพื้นทึบ contrast สูง พร้อมข้อความ urgency; ปกติใช้เขียวและเร่งด่วนใช้แดง รวมถึงแก้ grid เดิมให้เต็มความกว้างคอลัมน์เดียวหลังถอด aside
- ย้าย metadata ระดับความเร่งด่วน/ผู้ถาม/ผู้รับผิดชอบหลักจาก aside ไปเป็น `ข้อมูลเคส` popover บน chat-bubble ที่เข้าถึงได้ด้วย label/role, click/tap, hover, keyboard focus, Escape + คืน focus, outside click และคง state ระหว่าง Livewire morph; panel มือถือจำกัดใน viewport และ scroll ได้
- คงการแก้ไขประเภทคำถามและ keyword tags เฉพาะทีม DIS ผ่าน partial แยก พร้อมคง answer revision visibility, author/time attribution, references และ attachment/editor flows เดิม

### Verification

- `php artisan test tests/Feature/CaseReadingUxTest.php tests/Feature/CaseFlowTest.php`: **18 passed, 100 assertions**
- `php artisan test`: **112 passed, 1 failed, 670 assertions**; failure เดิม `AuthFlowTest::test_auth_pages_are_available` คาดข้อความ login `ยินดีต้อนรับกลับ` แต่ view ปัจจุบันใช้ `ยินดีต้อนรับ` (ไม่เกี่ยวกับ T28)
- `php artisan view:cache` และ `php -l app/Livewire/Cases/Show.php`: ผ่าน; `docker compose build app`/`up -d app` และ Vite production build ผ่าน (มี optional `fontaine` warning เดิม)
- Authenticated browser smoke ด้วย synthetic account/cases ที่ผู้ใช้อนุญาต: desktop 1280×900 ตรวจ heading สีแดง/เขียวเต็มความกว้าง, urgent/normal text, answer/reference content, ไม่มี `.dis-case-aside`/ประวัติการรับงาน, popover click/hover, Escape คืน focus และ outside close; mobile 360×800 ตรวจ panel อยู่ใน viewport (`left=16`, `right≈329`, `top=16`, `bottom≈247`) และไม่มี horizontal overflow (`scrollWidth=345`, `clientWidth=345`)
- Livewire state smoke เรียก `saveQuestionTypes` บน component โดยไม่คลิกนอก popover: หลัง morph `aria-expanded=true` และ panel ยังแสดง; metadata save แสดง success Toast ตาม contract
- Cleanup หลังตรวจ: ลบ synthetic user/cases และตรวจ `user=0`, cases/notifications/messages/assignment events/revisions/references/question types/tags/redactions ที่เกี่ยวข้องเป็น `0`; browser กลับ `/login`

### Remaining limitation

- ยังไม่มี physical-device/native screen-reader audit; หลักฐาน accessibility ใช้ browser accessibility snapshot และ desktop/mobile viewport ใน local runtime
- Full suite ยังมี failure เดิมของข้อความหัวข้อ login ตามที่ระบุข้างต้น; ไม่เกี่ยวกับการเปลี่ยน T28

## T27 — Case header actions และย้อนกลับพร้อมตัวกรอง — 2026-12-05

T27 implementation เสร็จใน working tree และอัปเดต [Issue #33](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/33) พร้อมหลักฐานด้านล่าง; Issue ปิดแล้วหลัง focused tests และ authenticated desktop/mobile smoke ครบตาม acceptance

### Scope delivered

- ย้าย action ของเคสไว้ด้านบนขวาและใช้ icon + ข้อความตามลำดับ `รับงาน`, `ปิดเคส`, `ย้อนกลับ`, `ซ่อนเคส`; ลบปุ่มรับงาน/ปิดเคสซ้ำด้านล่าง
- คง server authorization, transaction lock, audit event, persistence และ toast เดิมของ `accept`, `closeCase` และ redaction; ปรับชื่อ redaction เป็น “ซ่อนเคส” เท่านั้น และเพิ่ม confirmation ที่ระบุว่าปกปิด/แทนที่ข้อมูลและกู้กลับจากหน้าจอไม่ได้
- แสดงรับงานเฉพาะ DIS ที่เคส pending และยังไม่มีผู้รับผิดชอบ; แสดงปิดเคสเฉพาะผู้ถามหรือ DIS เมื่อเคสยังไม่ปิด/ไม่ถูกปกปิด; ซ่อนเคสเฉพาะ DIS ที่ยังไม่ถูกปกปิด
- เพิ่ม safe return state จาก `/cases` ผ่าน query ที่อนุญาตเฉพาะ `search`, `status`, `question_type`; ค่าไม่ถูกต้องหรือ `return` URL ภายนอกถูกละทิ้งและ fallback เป็น `/cases` โดยไม่รับ arbitrary return URL
- เพิ่มการ hydrate ตัวกรองบน `/cases` จาก query ที่ตรวจค่าแล้ว เพื่อให้ย้อนกลับแล้วได้คำค้น/สถานะ/ประเภทคำถามเดิมโดยยังคง scope ตามสิทธิ์ผู้ใช้

### Verification

- `php -l` สำหรับ `app/Livewire/Cases/Index.php` และ `app/Livewire/Cases/Show.php`: ผ่าน
- `php artisan view:cache`: ผ่าน
- `php artisan test tests/Feature/CaseFlowTest.php`: **16 passed, 81 assertions**
- `php artisan test`: **110 passed, 1 failed, 651 assertions**; failure เดิมที่ `AuthFlowTest::test_auth_pages_are_available` คาดหัวข้อ login เก่า `ยินดีต้อนรับกลับ` แต่ view ปัจจุบันใช้ `ยินดีต้อนรับ` (ไม่เกี่ยวกับ T27)
- `php artisan view:cache`: ผ่านหลัง rebuild ล่าสุด
- `docker compose ps`: app และ PostgreSQL healthy/up; named volumes เดิมถูกใช้ต่อและไม่ได้ reset/ลบ
- Authenticated browser smoke ด้วยบัญชีสังเคราะห์ที่ผู้ใช้อนุญาตแล้ว: desktop 1280×900 ตรวจ action ทั้ง 4 พร้อม icon, สีพื้นทึบเขียว/แดง, ขนาด 44px และไม่มีการตัดข้อความ; mobile 360×800 ตรวจการ wrap เป็น 2 แถว, `white-space: nowrap` และไม่มี horizontal overflow (`scrollWidth=345`, `clientWidth=345`)
- Authenticated mutation smoke บน fixture เดียวกัน: กด `รับงาน` ได้ toast สำเร็จและสถานะเป็นกำลังดำเนินการ, กด `ปิดเคส` ได้ toast สำเร็จและสถานะเป็นปิดเคส, กด `ซ่อนเคส` แสดง confirmation ตาม Q1 แล้วได้ toast สำเร็จและเนื้อหาถูกแทนที่เป็นข้อมูลปกปิด
- Navigation smoke: จาก `/cases?search=T27%20synthetic&status=pending&question_type=all` เข้าเคสแล้วกด `ย้อนกลับ` กลับ `/cases?search=T27%20synthetic&status=pending` พร้อม search/status เดิม; malformed/external return URL ถูกทดสอบใน `CaseFlowTest`
- Cleanup: ลบบัญชี/เคส synthetic id 66/33 จาก navigation smoke และ id 67/34 จาก mutation smoke; ตรวจซ้ำทั้งสองชุดแล้ว `user=0`, `case=0`, notifications/messages/assignment events/redactions ที่ผูกกับเคสเป็น 0

### Remaining limitation

- ยังไม่ได้ทำ physical-device/native screen-reader audit; browser smoke ใช้ local desktop/mobile viewport และ accessibility snapshot เท่านั้น
- Issue #33 ปิดแล้ว; T28/T29/T30 ยังไม่เริ่มตาม dependency เดิม

## T26 — Navbar notification toggle menu and keyboard UX — 2026-12-05

T26 implementation is complete in the working tree and documented in the now-closed [Issue #31](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/31). The temporary account and fixture data were deleted after the authorized authenticated browser verification.

### Scope delivered

- Replaced the static Navbar notification link with the Livewire `notifications.menu` component. The menu opens/closes in place, shows the latest 10 authorized notifications, unread count, event label, timestamp, read state, empty state, and a `/notifications` “ดูทั้งหมด” link.
- Reused `NotificationMenuService` from T25 for every render/open. Opening an item marks it read only after the server rechecks the authenticated active user, current session version, visible non-redacted case, and recipient/team boundary; the destination is server-generated.
- Added accessible menu semantics (`aria-haspopup`, `aria-expanded`, `role="menu"`, `role="menuitem"`, descriptive labels, unread status text) without exposing private case subject/question/message content.
- Added keyboard behavior for ArrowUp/ArrowDown/Home/End, Escape close with focus return to the trigger, and ArrowDown entry from the trigger. Outside clicks close without stealing focus. Livewire morph replacement is handled with pending focus state so click/keyboard entry reliably focuses the first menu item. Menu content has an internal scroll region and responsive width/max-height constraints; on narrow viewports it is fixed to the viewport from the trigger so the Navbar horizontal scroller cannot clip it, with resize re-anchoring.
- Added `NotificationMenuComponentTest` covering closed/open markup, accessible roles, fresh read-state snapshots after reopen, and secure mark-read/server redirect behavior.

### Verification

- Focused T26 + notification regression: 14 tests passed, 65 assertions (`NotificationMenuComponentTest`, `NotificationMenuFlowTest`, `NotificationFlowTest`).
- Full `php artisan test`: 109 tests passed, 639 assertions.
- `php artisan view:cache` passed.
- `npm run build` passed; existing optional `fontaine` warning only.
- `docker compose build app` and `docker compose up -d app` passed; PostgreSQL and named volumes were preserved.
- Authorized authenticated browser smoke used a temporary requester account and synthetic case/notification fixture, then deleted both. Desktop 1280×900 verified the toggle, accessible menu tree, exactly 10 preview items, internal scrolling, outside-click close, Escape close/focus return, keyboard ArrowDown navigation, “ดูทั้งหมด” navigation, mark-read redirect to `/cases/30`, success toast, and no private subject/question in the menu. Mobile 360×800 verified the same menu/focus behavior, viewport-contained fixed panel, internal scrolling, and no horizontal overflow (`scrollWidth=345`, `clientWidth=345`).
- Authenticated state coverage included 0 notifications (empty state), 1 unread plus >10 total (latest-10 cap and read/unread labels), and suspended-account reload returning to `/login`. Accessibility snapshot exposed button/menu/menuitem roles and descriptive labels; physical hardware and a native screen-reader were not available.

### Remaining limitation

- Physical-device and hardware screen-reader audits remain outside this local environment. Server-side authorization for tampered/foreign IDs, revoked DIS, Admin-without-DIS, suspension, and redaction remains covered by `NotificationMenuFlowTest` and `NotificationFlowTest`.

## T25 — Secure notification menu data และ lifecycle — 2026-12-05

T25 implementation is complete in the working tree and ready for [Issue #31 / T26](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/31) to consume. The backend contract is isolated in `NotificationMenuService`; no dropdown structure, focus CSS, polling, realtime, new event type, or database migration was added.

### Scope delivered

- Added `NotificationMenuService::snapshot(User)` as the Navbar read model: latest 10 visible notifications, total unread count, `has_more`, stable event labels/timestamps/read state, server-generated target URL, and empty-state copy.
- Sanitized the payload to event metadata only; subject, question, context, messages, answer bodies, and other private case fields are never loaded or serialized.
- Added `NotificationMenuService::open(User, notificationId)` lifecycle: rebinds to the authenticated active user, rechecks current session version when present, resolves the visible non-redacted case again, marks read only after authorization, and returns the server-generated case route. Client-supplied target URLs are not accepted.
- Refactored `/notifications` open handling to use the same secure service while keeping the existing 50-item full-page list and T22/T23 success toast.
- Preserved existing notification event creation and `CaseNotification::scopeVisibleTo()` authorization behavior for requester/DIS/Admin-no-DIS, role revocation, suspension, and redaction.

### Verification

- Focused T25 + existing notification regression: 11 tests passed, 51 assertions (`NotificationMenuFlowTest`, `NotificationFlowTest`).
- Full `php artisan test`: 106 tests passed, 625 assertions.
- `npm run build` passed (existing optional `fontaine` warning only).
- `docker compose build app` and `docker compose up -d app` passed; PostgreSQL and named volumes were preserved.
- `php artisan view:cache` passed.

### Remaining scope

- Navbar dropdown markup, outside-click/Escape behavior, focus management, responsive scrolling, and browser visual verification remain T26 scope.

## T24 — Radio toggle ระดับความเร่งด่วน — 2026-12-05

T24 ดำเนินการเสร็จใน working tree และปิด [Issue #29](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/29) จาก parent [Issue #24](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/24) โดยคงสัญญา server เดิม (`normal`/`urgent`) และตรวจ authenticated browser ด้วยบัญชีสังเคราะห์ที่ได้รับอนุญาตแล้ว จากนั้นลบข้อมูลทดสอบและตรวจสอบซ้ำว่าไม่เหลือ

### ขอบเขตที่ทำ

- ปรับ `/cases/create` เป็น radio toggle group ที่เข้าถึงได้ด้วยคีย์บอร์ด มี `role="radiogroup"`, native radio semantics, label ชัดเจน และ default `ปกติ`
- แสดงสถานะที่เลือกด้วย check icon และข้อความ/สีร่วมกัน: ปกติเป็นเขียว, เร่งด่วนเป็นแดง; ตัวเลือกที่ไม่เลือกยังมีพื้นอ่อนและขอบสีตามประเภท
- เพิ่ม visible focus ring, responsive two-column desktop / one-column narrow viewport และคงคำเตือนทางคลินิกกับข้อความไม่รับประกัน SLA
- คง `wire:model.live`, validation `in:normal,urgent`, persistence และ T22/T23 toast contract; ไม่เปลี่ยน authorization, migration หรือ notification/realtime scope
- เพิ่ม feature coverage สำหรับ default/accessibility, persistence ของทั้งสองค่า และ malicious priority rejection

### Verification

- `npm run build` ผ่าน (มีเพียง optional `fontaine` warning เดิม)
- `docker compose build app` และ `docker compose up -d app` ผ่าน; PostgreSQL และ named volumes เดิมยังคงอยู่
- `php artisan view:cache` ผ่าน
- Focused T24/regression: 21 tests ผ่าน, 124 assertions (`UrgencyToggleTest`, `CaseFlowTest`, `ToastCoverageTest`)
- Full `php artisan test`: 100 tests ผ่าน, 592 assertions
- Impeccable detector สำหรับ view/CSS ที่แก้ไขคืนค่า `[]`
- Authenticated browser smoke ด้วยบัญชี `t24qa20261205` (สร้างตาม authorization และลบแล้ว): desktop viewport ตรวจ `radiogroup`/radio accessible names, selected normal green surface, visible focus ring, ArrowRight เปลี่ยนเป็น urgent, no overflow (`1265=1265`), ส่งเคส urgent สำเร็จพร้อม T22 toast และรายละเอียดแสดง `เร่งด่วน` หลัง reload
- Mobile viewport 360×800 ตรวจ no horizontal overflow (`345=345`), default normal, keyboard ArrowRight selection, visible focus ring และ accessibility tree ของ `fieldset`/`radiogroup`/radios; browser snapshot มีชื่อที่อ่านได้สำหรับทั้งสองตัวเลือก
- Cleanup: synthetic case id `29` และ user id `63` ลบอย่างเจาะจง (`deleted_cases=1`, `deleted_users=1`); rerun check คืน `user_id=NULL`, `case_ids=[]`

### ข้อจำกัดที่เหลือ

- การตรวจนี้ใช้ browser desktop และ mobile viewport/accessibility tree ใน local environment; physical handset และ hardware screen-reader audit ยังไม่สามารถทำใน environment นี้ได้

## T23 — Toast coverage for mutation/save flows — 2026-12-05

T23 implementation is complete in the working tree and tracked in [Issue #28](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/28). The issue remains OPEN because authenticated desktop/mobile browser verification for Register, Create Case, Profile, and Admin account save still needs an explicitly authorized temporary account; no account or persistent fixture was created in this pass.

### Scope delivered

- Wired the shared T22 `dis-toast` contract into Register validation/success redirect, Cases/Create validation/success redirect, forced ChangePassword validation/success redirect, Profile save/password validation and success, Admin account status/role/reset mutations, Case Show accept/message/close/tag/redaction/attachment mutations, Article Show revision/withdraw/redaction/attachment mutations, and Notifications/Index open redirect.
- Kept success feedback after persistence, and preserved inline validation plus `dis-focus-validation` for the first failing field. Added `data-validation-field` markers for Register, Create Case, Profile, ChangePassword, and Case Show message/file inputs.
- Used session `dis_toast` only for redirect boundaries and Livewire `dis-toast` for in-place mutations; no mutation emits both channels in the same flow. Password values and internal exception details are not included in feedback.
- Changed forced ChangePassword's session write to the framework `session()` helper so its existing session-version contract works in direct Livewire feature tests as well as browser requests.

### Verification

- `npm run build` passed; existing optional `fontaine` warning only.
- `docker compose build app` and `docker compose up -d app` passed; PostgreSQL and named volumes were preserved.
- `php artisan view:cache` passed.
- Focused T23 regression: 52 tests passed, 291 assertions (`ToastCoverageTest`, `ToastFlowTest`, Auth, Profile, Case, Article, Notification flows).
- Full `php artisan test`: 97 tests passed, 571 assertions.
- Browser public Register smoke without creating an account: desktop 1280px and mobile 360px both showed the controlled validation error Toast at top-center, red `rgb(180, 35, 24)`, with no horizontal overflow (`scrollWidth=clientWidth`); mobile Toast width was 336px. Authenticated mutation flows are covered by feature tests but not browser-tested in this pass because no temporary account authorization was available.

### Remaining limitation

- Leave Issue #28 OPEN until an explicitly authorized temporary account can be created, used, and deleted for authenticated desktop/mobile browser checks on Register success, `/cases/create`, `/profile`, and `/admin/users`. Real-device and screen-reader audits remain outside this local pass.

## T22 — Shared Toast top-center feedback — 2026-12-05

T22 is implemented from parent [Issue #24](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/24) and tracked in [Issue #27](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/27). The shared Toast renderer now presents a consistent, accessible success/error state without changing authorization, session, or persistence contracts.

### Scope delivered

- Moved the shared Toast region to top-center on desktop and mobile, including safe-area spacing and narrow-viewport sizing.
- Added high-contrast green success, red error, and blue informational surfaces with authored SVG state icons, readable copy, and an accessible close button.
- Success/info Toasts dismiss after approximately five seconds; error Toasts remain until the user closes them.
- Preserved the existing Livewire `dis-toast` event and session `dis_toast` bridge, added short-window duplicate suppression, and kept messages rendered as text content.
- Added `role=status`/`role=alert`, atomic live-region semantics, visible keyboard focus, and `prefers-reduced-motion` handling.

### Verification

- `npm run build` passed; existing optional `fontaine` warning only.
- `docker compose build app` and `docker compose up -d app` passed; existing PostgreSQL and named volumes were preserved.
- `php artisan view:cache` passed.
- `ToastFlowTest`: 2 passed, 12 assertions; focused Toast/Auth/Profile run: 22 passed, 130 assertions.
- Full `php artisan test`: 93 passed, 527 assertions.
- Browser smoke through the shared Livewire renderer on `/login`: desktop 1280px top-center success/error states, authored icon, accessible roles, duplicate suppression, error persistence beyond 5.2 seconds, close action, mobile 360px top-center/no overflow (`scrollWidth=345`, `clientWidth=345`), and reduced-motion (`animation: none`). No account or database fixture was created.
- Impeccable detector returned `[]` for the changed UI targets.

### Remaining limitation

- T23 still needs to audit every mutation/save flow and redirect so each consumer uses this shared Toast contract; this ticket verified the renderer seam itself. Real-device and full screen-reader audits remain outside this local pass.

## T21 — Profile and password change — 2026-12-05

T21 is implemented as the next vertical slice from [Issue #24](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/24), tracked in [Issue #26](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/26). Authenticated browser smoke is complete with a user-authorized temporary account, which was deleted after verification.

### Scope delivered

- Added authenticated `/profile` route and a Profile link in the account navigation.
- Profile edits are scoped to the active owner and cover display name, organization, position, and conditional `position_other`; username and roles are not editable.
- Legacy accounts with a null position remain editable without being forced to choose one; switching from `other` to a standard position clears stale `position_other`.
- Added voluntary password change with current-password verification, minimum length/confirmation validation, current-session preservation, and `session_version` invalidation for other sessions on their next request.
- Kept the existing forced temporary-password route and Admin reset flow separate and unchanged.

### Verification

- `docker compose build app` and `docker compose up -d app` passed; existing PostgreSQL and named volumes were preserved.
- `php artisan view:cache` passed.
- `php artisan test tests/Feature/ProfileFlowTest.php`: 6 passed, 40 assertions.
- `php artisan test tests/Feature/AuthFlowTest.php`: 14 passed, 78 assertions.
- Full `php artisan test`: 91 passed, 515 assertions.
- Browser `/profile` as an unauthenticated visitor redirected to `/login`.
- Authenticated browser smoke with a temporary account: desktop profile load/save, success toast, wrong-current-password error toast, successful password change, logout/login with the new password, and mobile profile load/save all passed; mobile viewport had no horizontal overflow (`scrollWidth=345`, `clientWidth=345`). The temporary account was deleted afterward (`deleted=1`).
- Impeccable detector returned `[]` for the Profile view, authenticated layout, and app CSS.

### Remaining limitation

- Toast placement/color redesign remains a separate parent [Issue #24](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/24) concern: the existing stack renders top-right on desktop and near the bottom on mobile. T21 consumes the existing toast contract and does not change that shared behavior.

## T20 — ตำแหน่งสมาชิกตอนสมัครและในตาราง Admin — 2026-12-05

T20 เสร็จตามขอบเขตใน [Issue #25](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/25) และ parent [Issue #24](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/24) โดยเพิ่มตำแหน่งส่วนตัวโดยไม่เปลี่ยนสิทธิ์

### Scope

- เพิ่ม migration 2026_12_05_000020_add_position_to_users_table ด้วย position และ position_other แบบ nullable เพื่อให้บัญชีเดิมใช้งานต่อได้
- เพิ่ม catalog ค่า physician, pharmacist, nurse, student, other และ label ภาษาไทยใน User model; positionLabel() แสดง อื่นๆ: ... หรือ ไม่ระบุตำแหน่ง
- หน้า Register บังคับเลือกตำแหน่ง; เลือก other ต้องระบุรายละเอียดและ trim; ตำแหน่งมาตรฐานจะเก็บ position_other เป็น null
- หน้าจัดการบัญชี Admin แสดงคอลัมน์ตำแหน่ง โดยคง controls สถานะ/สิทธิ์เดิม
- การสมัครยังสร้าง roles เป็น requester เสมอ แม้เลือก pharmacist; ไม่มี client field ใดเพิ่ม DIS/Admin

### Verification

- docker compose build app ผ่าน; มีเพียงคำเตือน optional fontaine เดิมจาก Vite build
- docker compose up -d app ผ่าน; app ขึ้นที่ localhost:8080, PostgreSQL healthy ที่ 55433
- php artisan test tests/Feature/AuthFlowTest.php: 14 passed, 78 assertions
- php artisan test: 85 passed, 475 assertions
- php artisan view:cache ผ่าน
- php artisan migrate:status: migration T20 Ran, batch 12
- Browser /register ที่ viewport 375px: มีตัวเลือกตำแหน่งครบ 5 ค่า, เลือก other แสดงช่องรายละเอียด, scrollWidth=360 เท่ากับ clientWidth=360
- named volumes เดิม pharmacy_dis_laravel_pharmacy_dis_pgdata และ pharmacy_dis_laravel_pharmacy_dis_storage ยังคงอยู่; ไม่มีการสร้าง/ลบ volume

### UI follow-up — register form order and select styling — 2026-12-05

- Updated the register form so the Position field appears before Organization.
- Styled the Position select with the same width, height, padding, border, radius, colors, font, and focus treatment as the other form inputs; the five existing options and `other` detail behavior are unchanged.
- Verification: `docker compose build app` and `docker compose up -d app` passed; `php artisan view:cache` passed; `AuthFlowTest` passed (14 tests, 78 assertions); browser `/register` at 375px confirmed the new order, matching computed styles, all five options, the `other` detail field, and no horizontal overflow (`scrollWidth=360`, `clientWidth=360`); impeccable detector returned `[]`.
- No migration, authorization, role, or named-volume changes were made for this UI follow-up.

### Limitations

- Browser evidence เป็น viewport simulation ยังไม่ใช่ real-device matrix หรือ screen-reader audit
- การแก้จาก อื่นๆ เป็นตำแหน่งมาตรฐานจะทำใน Profile ของ T21; T20 ครอบคลุมเฉพาะการสมัครและการเก็บค่าเริ่มต้น
- ไม่ได้สร้าง credential ใหม่ ไม่ลบข้อมูล local และไม่ reset/clean dirty tree

---

## ข้อกำหนดใหม่: Account and interaction enhancements — 2026-12-05

- ผู้ใช้ยืนยันคำแนะนำ Q1–Q7 ของ `/grill-with-docs` ทั้งหมด บันทึกใน [account-ux-enhancements.md](./docs/account-ux-enhancements.md) และเชื่อมจาก SPEC/doc พร้อมเพิ่มคำศัพท์ตำแหน่งใน CONTEXT
- สร้าง [Issue #24](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/24) เป็น ready-for-agent: ตำแหน่งสมัครสมาชิก, Profile, current-password verification และยกเลิก session อื่น, toast ทุกการบันทึกแบบ top-center เขียว/แดง, urgency radio toggle และ Navbar notification menu
- ข้อกำหนดและเกณฑ์ตรวจรับพร้อมแล้ว แต่ยังไม่ได้พัฒนาฟีเจอร์หรือรันทดสอบแอปในรอบนี้ Issue ต้องคง OPEN จนพัฒนาและตรวจรับครบ
- ตรวจ duplicate จาก GitHub Issues แล้วก่อนสร้าง; ตรวจ diff ของเอกสารที่ tracked และตรวจอ่านไฟล์ใหม่ โดยรักษา dirty tree เดิม ไม่มี runtime/database/volume/credential changes
- งานถัดไปเมื่อได้รับคำสั่งพัฒนา: อ่านข้อกำหนด #24 และเอกสารโปรเจค ตรวจ runtime/dirty tree สด ทำ vertical slices พร้อมทดสอบ แล้วอัปเดต Issue และ handoff ตาม completion rule

---

วันที่ส่งต่อ: 2026-12-03  
โครงการ: `D:\Project\Pharmacy_DIS_laravel`  
ขอบเขตนี้อ้างอิง [AGENTS.md](./AGENTS.md), [SPEC.md](./SPEC.md), [CONTEXT.md](./CONTEXT.md) และ [doc.md](./doc.md)

## T09 — แจ้งเตือนภายในเว็บ (Issue #10)

T09 เสร็จตามขอบเขตและมีหลักฐานใน [GitHub Issue #10](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/10) ก่อนปิด issue:

- เพิ่มตารางถาวร `case_notifications` สำหรับผู้รับ เหตุการณ์ เคส และ `read_at` โดยไม่คัดลอก subject, question หรือข้อความสนทนาลง notification
- สร้างแจ้งเตือนหลังบันทึกเหตุการณ์สำเร็จสำหรับคำถามใหม่ถึงผู้ใช้ที่ active และมีบทบาท DIS, การรับ/มอบหมายงานถึงผู้รับที่ยังมีบทบาท DIS และคำตอบที่อนุมัติถึงผู้ถามที่ active
- เพิ่มหน้า `/notifications` และเมนูพร้อม unread badge; เปิดรายการจะ mark read แล้วไปยัง route เคสที่ยังตรวจสิทธิ์ซ้ำฝั่งเซิร์ฟเวอร์
- `CaseNotification::scopeVisibleTo()` ตรวจผู้รับ active, บทบาท DIS ปัจจุบัน และสิทธิ์ requester ของเคสทุกครั้ง; Admin ที่ไม่มี DIS ไม่ได้รับ/ไม่เห็นแจ้งเตือนทีม และ role revocation/suspension ใช้กับ notification เก่าทันที
- ไฟล์หลัก: [CaseNotification.php](./app/Models/CaseNotification.php), [CaseNotificationManager.php](./app/Services/CaseNotificationManager.php), [Notifications/Index.php](./app/Livewire/Notifications/Index.php), [NotificationFlowTest.php](./tests/Feature/NotificationFlowTest.php), migration `2026_12_03_000013_create_case_notifications_table.php`, layout/view/routes/CSS และจุดสร้าง/รับงาน/อนุมัติคำตอบใน Cases

การตรวจสอบ T09:

- `docker exec pharmacy_dis_laravel-app-1 php artisan test` ผ่าน **42 tests, 183 assertions**
- Browser smoke ผ่าน desktop และ viewport mobile: เห็น new-question notification, เปิดเคสที่มีสิทธิ์, mark read และหลังถอน DIS role แล้ว reload ไม่เห็น notification เก่า; ใช้ข้อมูลสังเคราะห์ชั่วคราวและลบแล้ว ตรวจ `case_count=0,user_count=0`
- `docker compose build app` และ `docker compose up -d app` ผ่าน; db ไม่ถูก recreate และ volumes เดิมยังใช้ต่อ

ข้อจำกัด T09: รายการหน้าเว็บแสดงล่าสุดไม่เกิน 50 รายการ, ไม่มีช่องทางแจ้งเตือนภายนอกและไม่มี SLA ตามสเปก, browser mobile เป็น viewport simulation ไม่ใช่อุปกรณ์จริงหลายรุ่น; ยังไม่ได้ทำ stress/load test ของ notification fan-out.

## UI/UX — Modern Pharmacy DIS (Issue #15)
งาน redesign UI เสร็จและปิดใน [GitHub Issue #15](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/15)
- เพิ่ม [modern-ui.css](./resources/css/modern-ui.css) เป็น visual layer กลาง: teal/indigo tokens, glass surfaces, card lift, entrance transition, focus ring, responsive navigation และ `prefers-reduced-motion`
- ติดตั้ง `blade-ui-kit/blade-icons` และ `blade-ui-kit/blade-heroicons`; ใช้ Heroicons ใน brand, logout, primary navigation และ dashboard actions ใน [auth.blade.php](./resources/views/components/layouts/auth.blade.php) และ [dashboard.blade.php](./resources/views/dashboard.blade.php)
- Verification: `docker compose build app`, `docker compose up -d app`, browser smoke login/dashboard/cases เห็น icon จริง, mobile viewport 375px ไม่เกิด horizontal overflow, `docker exec pharmacy_dis_laravel-app-1 php artisan test` ผ่าน **46 tests, 227 assertions**, และ `git diff --check` ผ่าน
- ล้าง synthetic browser user แล้ว; ไม่เปลี่ยน authorization/domain behavior และไม่เพิ่ม JavaScript animation dependency
- ข้อจำกัด: browser evidence เป็น desktop กับ responsive viewport path; ยังไม่มี real-device matrix

## T10 — ปกปิดข้อมูลและนำไฟล์ออก (Issue #11)
T10 เสร็จตามขอบเขตและมีหลักฐานใน [GitHub Issue #11](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/11)
สิ่งที่ส่งมอบใน T10:
- เพิ่ม redaction fields และ stable `redaction_key` ให้เคส ข้อความ คำตอบ บทความ revision และไฟล์ พร้อมตาราง `redactions` ที่เก็บเฉพาะ target metadata, actor และเวลา โดยไม่เก็บเหตุผลหรือเนื้อหาลับ
- เพิ่ม [RedactionManager.php](./app/Services/RedactionManager.php) ให้ active DIS ปกปิดเคส/ประวัติ/ข้อความ/คำตอบ/บทความ และ revoke ไฟล์จากทุกจุดอ่าน; การปกปิดบทความถอนการเผยแพร่และเพิ่ม version เพื่อกัน stale write/approval ฟื้นข้อมูล
- query/search/notification/direct attachment access ตรวจ redaction ฝั่ง server; ไฟล์จริงยังคงอยู่ใน storage เพื่อ backup/audit แต่ไม่สามารถเปิดผ่าน application ได้ และ upload ใหม่ไปยัง target ที่ถูกปกปิดถูกปฏิเสธ
- เพิ่มปุ่มยืนยันในหน้าเคสและบทความ, ปุ่มปกปิดข้อความ/คำตอบ และปุ่มนำไฟล์ออกจากการเข้าถึง พร้อม responsive state ที่ซ่อน editor และ content เดิมหลังปกปิด
การตรวจสอบ T10:
- `docker exec pharmacy_dis_laravel-app-1 php artisan test` ผ่าน **46 tests, 227 assertions**; [RedactionFlowTest.php](./tests/Feature/RedactionFlowTest.php) ครอบคลุม current/history/search/notification/file URL, role revocation, stale writes และ article withdrawal
- focused redaction suite ผ่าน **4 tests, 44 assertions**
- Browser smoke ผ่าน desktop และ viewport จำลอง mobile: DIS ยืนยันการปกปิดเคสและบทความได้, secret content เปลี่ยนเป็น `[ข้อมูลถูกปกปิด]`, editor/ไฟล์/การส่งข้อความถูกซ่อน; fixture สังเคราะห์ถูกล้างแล้วและยืนยันเหลือ case/article/user/attachment เป็นศูนย์
- `docker compose build app` และ `docker compose up -d app` ผ่าน; PostgreSQL และ named volumes เดิมถูกคงไว้
ข้อจำกัด T10:
- ไฟล์ถูก revoke จาก access control แต่ยังไม่ลบ physical object จาก storage เพื่อคงความสามารถด้าน backup/audit; การ restore/reapply เป็นขอบเขตของ T11
- browser mobile เป็น viewport simulation ไม่ใช่อุปกรณ์จริงหลายรุ่น และยังไม่มี multi-process stress test เพิ่มเติมนอกเหนือจาก stale/row-lock tests

## สถานะล่าสุด

T08 เรื่องค้นหาบทความและเคสเสร็จแล้วในรอบนี้ โดยบันทึกผลไว้ใน [GitHub Issue #9](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/9)

สิ่งที่ส่งมอบใน T08:

- เพิ่มค้นหาแบบ case-insensitive สำหรับบทความที่เผยแพร่แล้ว โดยค้น title และ body ของ revision ปัจจุบันเท่านั้น จึงไม่รวม draft/withdrawn ในผล จำนวน หรือ snippet
- เพิ่มค้นหาเคสตาม subject, question, context และข้อความสนทนา พร้อมกรองสถานะ pending / in_progress / answered / closed
- คง authorization ใน query: ผู้ถามค้นได้เฉพาะเคสตัวเอง, DIS ค้นได้ทุกเคส, Admin ที่ไม่มี DIS ไม่ได้ขอบเขตทีม และโหลดบทบาทสดทุก request เพื่อให้ถอนสิทธิ์มีผลกับการค้นครั้งถัดไป
- เพิ่ม count, empty state และตัวอย่างข้อความในหน้ารายการเดิม รองรับการค้นคำไทย/อังกฤษโดยไม่เพิ่ม OCR, semantic search หรือ dependency ใหม่

ไฟล์หลักของ T08 คือ [app/Livewire/Articles/Index.php](./app/Livewire/Articles/Index.php), [app/Livewire/Cases/Index.php](./app/Livewire/Cases/Index.php), [resources/views/livewire/articles/index.blade.php](./resources/views/livewire/articles/index.blade.php), [resources/views/livewire/cases/index.blade.php](./resources/views/livewire/cases/index.blade.php), [resources/css/app.css](./resources/css/app.css), [tests/Feature/ArticleFlowTest.php](./tests/Feature/ArticleFlowTest.php) และ [tests/Feature/CaseFlowTest.php](./tests/Feature/CaseFlowTest.php)

T07 เรื่องไฟล์แนบและการเข้าถึงตามสิทธิ์เสร็จแล้วและปิดใน [GitHub Issue #8](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/8)

สิ่งที่ส่งมอบใน T07:

- เก็บไฟล์แนบแบบถาวรสำหรับเคส ข้อความ คำตอบ และ revision ของบทความ
- จำกัด PDF/JPEG/PNG ไม่เกิน 10 MB ต่อไฟล์ และไม่เกิน 5 ไฟล์ที่ยังใช้งานต่อรายการ
- ตรวจสิทธิ์ฝั่งเซิร์ฟเวอร์ก่อนเปิดไฟล์ผ่าน protected controller; เคสจำกัดผู้ถามหรือทีม DIS และบทความจำกัด revision ที่เผยแพร่ปัจจุบัน
- รองรับการถอนบทความโดยไม่ทำให้ไฟล์ของ revision ที่ถอนถูกเปิดผ่าน URL โดยตรง
- เพิ่ม upload/รายการไฟล์/preview-download ในหน้าเคสและบทความ พร้อมรองรับจอแคบ
- ใช้ named volume แยกสำหรับ storage ของ Laravel และคง PostgreSQL volume เดิม

ไฟล์หลักที่เกี่ยวข้องคือ [AttachmentManager.php](./app/Services/AttachmentManager.php), [AttachmentAccess.php](./app/Support/AttachmentAccess.php), [AttachmentController.php](./app/Http/Controllers/AttachmentController.php), [Attachment.php](./app/Models/Attachment.php), migration [2026_12_03_000012_create_attachments_table.php](./database/migrations/2026_12_03_000012_create_attachments_table.php), [AttachmentFlowTest.php](./tests/Feature/AttachmentFlowTest.php), [attachments.blade.php](./resources/views/components/attachments.blade.php) และ [docker-compose.yml](./docker-compose.yml)

## Runtime และข้อมูลถาวร

- แอป: `pharmacy_dis_laravel-app-1`, เปิดที่ `http://localhost:8080`
- PostgreSQL: `pharmacy_dis_laravel-db-1`, host port `55433`
- PostgreSQL volume: `pharmacy_dis_laravel_pharmacy_dis_pgdata` → `/var/lib/postgresql/data`
- Laravel storage volume: `pharmacy_dis_laravel_pharmacy_dis_storage` → `/var/www/html/storage/app`
- ตรวจด้วย `docker compose ps` และ `docker compose config` ก่อนเปลี่ยน runtime หรือ volume

อย่าลบหรือสร้าง volume ใหม่เพื่อแก้ปัญหาทั่วไป เพราะจะทำให้ข้อมูลบัญชีและข้อมูลทดสอบเดิมหายได้

## หลักฐานการตรวจสอบ

- `docker exec pharmacy_dis_laravel-app-1 php artisan test` ผ่าน: **46 tests, 227 assertions** หลัง rebuild เฉพาะ app image; PostgreSQL และ named volumes เดิมยังอยู่
- `docker compose build app` และ `docker compose up -d app` ผ่าน; `docker compose ps` แสดง app และ db healthy/running และตรวจ volume เดิม `pharmacy_dis_laravel_pharmacy_dis_pgdata` กับ `pharmacy_dis_laravel_pharmacy_dis_storage` แล้ว
- T08 integration/Livewire tests ครอบคลุม published-only article search, draft/withdrawn exclusion, requester/DIS scope, message search, status filter และ role revocation ระหว่าง session
- Authenticated browser smoke ของ T08 ผ่านด้วย account/case สังเคราะห์ชั่วคราวที่ล้างออกแล้ว: `/articles` ได้ 1 published result พร้อม count/snippet และ `/cases` ได้ 1 own-case result พร้อม count/snippet; unauthenticated smoke ยืนยัน `/articles` และ `/cases` redirect ไป `/login`
- `AttachmentFlowTest` ครอบคลุมสิทธิ์ผู้ถาม/ทีม DIS/ผู้ใช้อื่น/Admin, บัญชีถูกระงับ, MIME ไม่ถูกต้อง, ไฟล์เกินขนาด, ไฟล์ลำดับที่ 6 และการถอนบทความ
- Browser smoke: สร้างเคสทดสอบและอัปโหลด `t07-smoke.pdf`; ไฟล์แสดงในหน้าเคสและ fetch protected URL ได้ HTTP 200 พร้อม `application/pdf` และ `Content-Disposition: attachment`
- Mobile smoke ที่ viewport 375px: หน้า `/cases/create` ไม่ล้นแนวนอน, file input รองรับ PDF/JPEG/PNG และเลือกหลายไฟล์ได้

## ข้อมูลทดสอบและการทำความสะอาด

มีข้อมูลสังเคราะห์สำหรับตรวจรับในฐานข้อมูล local ได้แก่เคส #11–#13 และไฟล์แนบของเคส #13 รวมถึงบทความสังเคราะห์จากงานก่อนหน้า ข้อมูลเหล่านี้ไม่ใช่ข้อมูลผู้ป่วยจริงและควรคงไว้เพื่อทำซ้ำการตรวจรับ จนกว่าจะได้รับคำสั่งให้ล้างโดยเฉพาะ การล้างต้องพิจารณาทั้งฐานข้อมูลและ `pharmacy_dis_laravel_pharmacy_dis_storage` พร้อมกัน

## ข้อจำกัดและความเสี่ยงคงเหลือ

- ยังไม่มี stress harness แบบหลาย process สำหรับชนกันที่ขีดจำกัด 5 ไฟล์; application ใช้ row lock ภายใน transaction ที่เรียกผ่าน flow ปกติ
- ตรวจบน browser desktop และ viewport จำลอง mobile แล้ว แต่ยังไม่ได้ตรวจบนอุปกรณ์จริงหลายรุ่น
- ยังไม่ได้ตรวจบนอุปกรณ์จริงหลายรุ่น
- Search ใช้ SQL `LOWER(...) LIKE ...` เพื่อให้ทำงานได้ทั้ง SQLite test harness และ PostgreSQL runtime; ยังไม่มี index เฉพาะ full-text สำหรับข้อมูลขนาดใหญ่
- ยังไม่มี stress harness แบบหลาย process สำหรับชนกันที่ขีดจำกัด 5 ไฟล์; application ใช้ row lock ภายใน transaction ที่เรียกผ่าน flow ปกติ

## งานถัดไป

1. อ่าน [AGENTS.md](./AGENTS.md), [SPEC.md](./SPEC.md), [CONTEXT.md](./CONTEXT.md), [doc.md](./doc.md) และไฟล์นี้
2. ตรวจ GitHub Issues ของ repository แล้วเลือก ticket ที่ยังเปิดอยู่; T10/#11 เสร็จแล้ว รอบถัดไปตาม dependency คือ T11/#12 กู้คืนหรือจัดการรายการ redaction
3. ตรวจ `docker compose ps`, volume mapping และฐานข้อมูลก่อนแก้ไข
4. ตรวจ dirty tree และรักษาการเปลี่ยนแปลงเดิม ห้าม reset/clean โดยไม่มีคำสั่งชัดเจน
5. ทำงานเป็น vertical slice พร้อมทดสอบ แล้ว update Issue ที่เกี่ยวข้องก่อนรายงานผู้ใช้

## Prompt สำหรับ session ถัดไป
หลัง T10/#11 เสร็จแล้ว งานถัดไปตาม dependency คือ T11/#12 สำหรับกู้คืนหรือจัดการรายการ redaction; ต้องอ่าน handoff ฉบับนี้และตรวจสถานะจริงก่อนเริ่ม

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
T07/#8, T08/#9, T09/#10 และ T10/#11 ทำเสร็จพร้อมหลักฐานใน handoff นี้; ให้ตรวจ issue ที่ยังเปิดอยู่โดยยังไม่เริ่ม T10/#11
ตรวจ docker compose ps และ volume เดิมก่อนแก้ไข: pharmacy_dis_laravel_pharmacy_dis_pgdata กับ pharmacy_dis_laravel_pharmacy_dis_storage
ตรวจ dirty tree โดยห้าม reset/clean งานเดิม รักษาข้อมูลทดสอบ local และห้ามใส่ credential ลง source หรือเอกสาร
รันทดสอบที่เหมาะสม โดยอย่างน้อย docker exec pharmacy_dis_laravel-app-1 php artisan test
เมื่อเสร็จให้อัปเดต GitHub Issue ที่เกี่ยวข้องด้วย scope, verification และข้อจำกัด แล้วปรับ HANDOFF.md ก่อนสรุป
```

## Continuity check — 2026-12-04

รอบนี้เป็นการตรวจสถานะและ readiness gate เท่านั้น ยังไม่เริ่ม T10/#11 หรือ T11/#12 และไม่มีการ reset/clean dirty tree, ลบข้อมูลทดสอบ local, เปลี่ยน named volume หรือใส่ credential ใด ๆ ลง source/documentation

### Scope

- อ่าน [AGENTS.md](./AGENTS.md), [SPEC.md](./SPEC.md), [CONTEXT.md](./CONTEXT.md), [doc.md](./doc.md), ไฟล์นี้ และคำแนะนำ issue/domain docs ก่อนตรวจ
- ตรวจ `git status --short --branch`; รักษาการเปลี่ยนแปลงเดิมทั้งหมดที่มีอยู่ก่อนรอบนี้
- ตรวจ Docker Compose/runtime และ named volumes เดิม: `pharmacy_dis_laravel_pharmacy_dis_pgdata` มีอยู่และ mount ไป `/var/lib/postgresql/data`; `pharmacy_dis_laravel_pharmacy_dis_storage` มีอยู่และ mount ไป `/var/www/html/storage/app`
- ตรวจ GitHub Issues ของ `Napatchouli/Pharmacy_DIS_Laravel`: #8/#9/#10/#11 ปิดแล้ว; issue ที่ยังเปิดคือ #12 (T11), #13 (T12) และ parent #1

### Verification

- `docker compose ps`: `pharmacy_dis_laravel-app-1` ทำงานที่ `localhost:8080`; `pharmacy_dis_laravel-db-1` healthy ที่ host port `55433`
- `docker compose config --volumes`: พบ `pharmacy_dis_pgdata` และ `pharmacy_dis_storage` ตาม Compose declaration
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **46 passed, 227 assertions**
- `git diff --check`: ผ่าน
- ไม่มีการ build/restart service, browser smoke หรือ backup/restore ในรอบนี้ เพราะขอบเขตคือการตรวจ continuity และไม่เริ่ม ticket ถัดไป

### Next gate and limitations

- งานถัดไปตาม dependency คือ T11/#12 เรื่องสำรอง/กู้คืนอย่างปลอดภัย แต่ต้องรอคำสั่งให้เริ่ม; T10/#11 ไม่ต้องเริ่มซ้ำ
- หลักฐาน browser/mobile, build และ T10 ที่มีอยู่เป็นหลักฐานจากรอบก่อนตามส่วนก่อนหน้าใน handoff; รอบนี้ยืนยันเฉพาะ runtime, volume, issue state และ test suite ปัจจุบัน
- ยังมีข้อจำกัดเดิม: ไม่มี real-device matrix และไม่มี multi-process stress harness สำหรับ race ของไฟล์; physical objects ที่ถูก revoke ยังอยู่ใน storage เพื่อ backup/audit ตามขอบเขต T11
## UI/UX polish — 2026-12-04

### Scope
- Refined the shared auth/app shell, dashboard and admin layout, active navigation, logout affordance, typography, spacing, form semantics, and Heroicons.
- Added a calm clinical visual system with readable Thai typography, restrained surfaces, clear focus states, searchable/form-friendly spacing, and mobile-safe controls.
- Kept domain behavior, authorization, local test data, credentials, and database/storage volumes unchanged.

### Verification
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: 46 passed, 227 assertions.
- `docker compose build app`, `docker compose up -d app`, and `php artisan view:cache` passed.
- Fresh local browser checks for login/register: no 500; 44px primary controls; semantic labels; no legacy `Passoword` typo; desktop/mobile render checked.
- `git diff --check` passed.

### Limitations
- No test credentials were created, so an authenticated dashboard/cases browser walkthrough and real-device matrix remain outstanding.
- Build reports only the existing optional `fontaine` optimization warning; it does not block the build.
- Existing dirty-tree changes were preserved; no reset/clean or volume cleanup was performed.

## Admin users data table — 2026-12-04

### Scope
- Replaced the admin account card list with a semantic data table in [users.blade.php](./resources/views/livewire/admin/users.blade.php).
- Added columns for account, organization, account status, approved permissions, and password reset.
- Replaced role/status text buttons with accessible `role="switch"` toggles showing `เปิด/ปิด` and `อนุมัติแล้ว/ยังไม่อนุมัติ`.
- Preserved the existing Livewire actions, confirmation dialogs, audit writes, last-active-admin guard, session invalidation, and case requeue behavior.
- Added calm clinical table styling, keyboard focus treatment, row hover, empty state, and explicit horizontal scrolling on narrow screens in [modern-ui.css](./resources/css/modern-ui.css).

### Verification
- `docker compose build app`: passed; existing optional `fontaine` optimization warning only.
- `docker compose up -d app`: passed; app running and PostgreSQL healthy.
- `docker exec pharmacy_dis_laravel-app-1 php artisan view:cache`: passed.
- Targeted data-table test: **1 passed, 5 assertions**.
- Full Laravel suite: **47 passed, 232 assertions**.
- Added regression coverage in [AuthFlowTest.php](./tests/Feature/AuthFlowTest.php) for table markup and permission switches.
- No reset/clean, credential creation, database cleanup, or volume replacement was performed.

### Limitations
- Authenticated browser visual smoke for `/admin/users` was not run because no test credential was created; unauthenticated navigation correctly redirected to `/login`.
- The Impeccable detector rerun was attempted but the local agent helper returned `helper_unknown_error`; static markup, build, targeted test, and full suite verification passed.

## T11 — Backup and restore — 2026-12-04

T11 is complete and [Issue #12](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/12) was updated with scope, verification, and limitations, then closed.

### Scope

- Added configurable daily PostgreSQL custom-format backup plus `storage/app` file backup to an external destination.
- Added libsodium secretbox encryption, atomic bundle/receipt writes, 30-day retention, restrictive file modes, and visible failure receipts/logging.
- Added metadata-only redaction ledger export and restore-time re-redaction. A newer current ledger is accepted for a historical pre-redaction bundle.
- Added fail-closed restore markers: `restore-status.json` is `blocked` and `RESTORE_BLOCKED` exists until database restore, storage checksum verification, ledger re-application, and final comparison succeed.
- Added [backup-restore.md](./docs/backup-restore.md), environment placeholders in [.env.example](./.env.example), and PostgreSQL 16-compatible SQL restore handling.

### Verification

- Focused `BackupFlowTest`: **4 passed, 15 assertions**.
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **51 passed, 247 assertions**.
- Runtime synthetic backup: redaction ledger export, encrypted bundle, success receipt, and 30-day retention completed.
- Runtime synthetic restore to a separate PostgreSQL database and isolated target: `ready/open_for_users=true`, 19 tables, and 36 storage files.
- Runtime re-redaction: 1 ledger row and 1 redacted message were applied before readiness.
- Historical bundle scenario passed: backup with 0 redactions, newer ledger with 1 redaction, restore completed only after re-redaction with `redactions=1` and `redacted_messages=1`.
- Invalid/orphan ledger scenarios stayed blocked with `open_for_users=false`.
- `docker compose build app`, `docker compose up -d app`, `docker compose ps`, and `php artisan schedule:list` passed. Scheduler entries run daily at `02:00` for ledger export and backup.
- Original named volumes were preserved and re-inspected: `pharmacy_dis_laravel_pharmacy_dis_pgdata` and `pharmacy_dis_laravel_pharmacy_dis_storage`. Synthetic databases and temporary `/tmp/t11-*` fixtures were removed after testing.

### Limitations

- Production still requires operator-provisioned external backup storage, key management, separate restore database, and a scheduler runner. No credential or key was added to source, documentation, or receipts.
- Verification used synthetic local databases and temporary container paths only; no real server or patient data was used.
- Redacted physical attachment objects remain in storage for backup/audit while application authorization prevents access, as specified by T10.
- `git diff --check` still reports pre-existing trailing whitespace in `.taste-skill/direction.json`; it was not changed because it belongs to earlier work.

## T12 — MVP acceptance and handoff — 2026-12-04

T12 is complete. [GitHub Issue #13](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/13) was updated with scope, verification, and limitations, then closed as completed. The detailed matrix is in [mvp-acceptance.md](./docs/mvp-acceptance.md).

### Scope

- Verified the Docker Compose MVP workflow with synthetic local data: authentication, requester case submission/read/close, DIS/admin navigation, article draft/editor/revision/self-approval/withdrawal, in-app notifications, and admin account management.
- Verified `/admin/users` as an accessible data-table with status/role switches and confirmation, including mobile-width rendering.
- Verified AC01–AC21 against the feature tests, runtime T11 evidence, and browser smoke; no new product code was required in T12.
- Kept the original dirty tree and named volumes unchanged; did not reset, clean, recreate PostgreSQL, or install on a hospital server.

### Verification

- `docker compose ps`: `pharmacy_dis_laravel-app-1` is serving `localhost:8080`; `pharmacy_dis_laravel-db-1` is healthy on host port `55433`.
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **51 passed, 247 assertions**.
- Browser smoke used synthetic credentials/data only: desktop 1280px, mobile viewport 375px, and tablet viewport 768px. It covered case flow, article editor save/reload, article redaction, article search, notifications, attachment controls/constraints, unauthenticated direct-route redirects, and admin table/toggle confirmation.
- Browser-created synthetic records were removed and verified at zero for the dedicated prefix: `users=0`, `cases=0`, `articles=0`. The temporary container credential file was removed and verified absent.
- T11 backup/restore and re-redaction evidence remains valid: encrypted backup/receipt, separate restore with `ready/open_for_users=true`, historical bundle re-redaction, and blocked invalid/orphan ledgers. Original volumes remain `pharmacy_dis_laravel_pharmacy_dis_pgdata` and `pharmacy_dis_laravel_pharmacy_dis_storage`.

### Limitations and next work

- Viewport checks are simulation rather than a real-device/browser matrix; no additional screen-reader, slow-network, or load/stress coverage was added.
- Browser smoke checked attachment UI constraints; actual attachment type/size/count/access behavior is covered by server integration tests, without repeating file-picker upload in every browser.
- Production still requires operator-provisioned external backup storage, key management, restore database, scheduler runner, LAN/VPN/HTTPS, and an RPO-24-hour operating process. No real credential or patient data was used or added to source, docs, Git, or fixtures.
- The remaining open post-MVP scope is [Issue #16](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/16) for keyword tags, multi-select question types, and references. It was not started in T12.

### Continuation prompt

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
T12/#13 ตรวจรับ MVP เสร็จและปิดแล้ว; ตรวจ issue ที่ยังเปิดอยู่ก่อนเริ่มงานใหม่
รักษา dirty tree, ข้อมูลทดสอบ local, PostgreSQL และ named volumes เดิม ห้าม reset/clean และห้ามใส่ credential ลง source หรือเอกสาร
งาน post-MVP ถัดไปคือ #16 เรื่อง keyword tags, multi-select question types และ references; แตก ticket แล้วตามส่วนล่าสุดด้านล่าง และต้องทดสอบสิทธิ์ฝั่ง server ในแต่ละ slice
เมื่อเสร็จให้อัปเดต GitHub Issue ด้วย scope, verification และข้อจำกัด แล้วปรับ HANDOFF.md ก่อนสรุป
```

## Post-MVP ticket breakdown — 2026-12-04

- Updated [Issue #1](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/1) status text to MVP accepted according to T12 #13; kept it open as the parent tracker. This is a status update referencing existing evidence, not a new production certification.
- Read the full [Issue #16](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/16) body/comments and checked existing issues for duplicates. Created seven ready-for-agent vertical slices with Parent/Blocked by and acceptance criteria for persistence, UI, server authorization, revision visibility, redaction/restore, and synthetic browser tests.

- [x] #17 — T13: จัดแท็กคำสำคัญของเคสปรึกษาเฉพาะทีม DIS; completed and closed; blocked by: ไม่มี
- [x] #18 — T14: จัดแท็กบทความตามฉบับร่างและฉบับเผยแพร่; completed and closed; blocked by: #17
- [x] #19 — T15: เลือกหลายประเภทคำถามและกรองคิวเคสของทีม DIS; completed and closed; blocked by: ไม่มี
- [x] #20 — T16: รายการอ้างอิงแบบมีโครงสร้างในฉบับคำตอบหลัก; completed and closed; blocked by: ไม่มี
- [x] #21 — T17: รายการอ้างอิงตามฉบับบทความและสถานะเผยแพร่; completed and closed; blocked by: ไม่มี
- [x] #22 — T18: ค้นผ่านแท็กโดยแยกผลบทความและเคสตามสิทธิ์; completed and closed; blocked by: ไม่มี
- [ ] #23 — T19: ตรวจรับ Post-MVP tags ประเภทคำถาม และอ้างอิง; blocked by: #17, #18, #19, #20, #21, #22

- GitHub parent #16 now includes the checklist and remains open until all acceptance criteria are met. T13/#17, T14/#18, T15/#19, T16/#20, T17/#21, and T18/#22 are complete and closed; T19/#23 remains the next implementation gate.
- Verification at the time of ticket planning was limited to GitHub issue/relationship read-back and dirty-tree inspection; the implementation and verification evidence for T13 is recorded in the section below.
- Original dirty tree and local database/storage were preserved. No reset/clean, fixture deletion, volume recreation, or production work was performed.

## T13 — Case keyword tags — 2026-12-04

T13 is complete. [GitHub Issue #17](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/17) was updated with scope, verification, and limitations, then closed as completed.

### Scope

- Added PostgreSQL-backed shared keyword tags with trimmed, case-insensitive canonical names and a unique normalized key.
- Added polymorphic case-tag persistence plus the shared ArticleRevision relation seam for T14; article tag UI remains intentionally deferred.
- Added active-DIS-only case UI to create, add, remove, and suggest multiple tags. Requesters, non-DIS admins, suspended accounts, and guests cannot read or write case tag metadata.
- Added redaction behavior that detaches case tags, records the `keyword_tags` metadata field in the redaction ledger, and blocks stale writes/restoration.
- Added accessible tag chips, remove actions, autocomplete suggestions, Heroicons, and a mobile-width overflow correction.

### Verification

- Focused `KeywordTagFlowTest`: **5 passed, 31 assertions**.
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **56 passed, 278 assertions**.
- Migration `2026_12_04_000016_create_keyword_tags_tables`: **Ran, batch 8**.
- `docker compose build app`, `docker compose up -d app`, `docker compose ps`, and `php artisan view:cache`: passed; app serves `localhost:8080` and PostgreSQL is healthy on host port `55433`.
- PostgreSQL concurrency probe used two concurrent container workers. Both returned the same tag id and the final normalized row count was **1**.
- Browser smoke used a synthetic DIS fixture: added two tags, reloaded to verify persistence, checked a 375px viewport, and confirmed no horizontal overflow. Synthetic user/case/tags were removed and verified at zero.
- Original volumes were re-inspected and preserved: `pharmacy_dis_laravel_pharmacy_dis_pgdata` and `pharmacy_dis_laravel_pharmacy_dis_storage`.

### Limitations and next gate

- Article tag UI and revision-specific article behavior are deferred to T14/#18.
- No global tag rename, merge, or delete workflow is included in T13.
- Browser narrow-width coverage is simulated; no real-device matrix or long-running stress harness was added.
- Existing dirty-tree changes were preserved. No reset/clean, credential addition, database cleanup outside the named synthetic fixture, or volume replacement was performed.
- `git diff --check` remains limited by pre-existing trailing whitespace in `.taste-skill/direction.json`; it was not changed.
- Parent #16 remains open. The next implementation gate is T14/#18 after this shared-tag foundation.

### Continuation prompt

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
T13/#17 เสร็จและปิดแล้ว ตรวจสถานะ Issue #16 และเริ่ม T14/#18 เรื่องแท็กบทความตามฉบับร่าง/ฉบับเผยแพร่
รักษา dirty tree, local PostgreSQL, named volumes และข้อมูลทดสอบเดิม ห้าม reset/clean และห้ามใส่ credential ลง source หรือเอกสาร
ก่อนสรุปให้รันทดสอบที่เหมาะสม อัปเดต Issue ที่เกี่ยวข้องด้วย scope, verification และข้อจำกัด แล้วปรับ HANDOFF.md
```

## T15 — Question types and DIS queue filter — 2026-12-04

T15 is complete. [GitHub Issue #19](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/19) was updated with scope, verification, and limitations, then closed as completed.

### Scope

- Added a fixed 20-option question-type catalog and PostgreSQL-backed `consultation_case_question_types` selections. A case can have multiple types, with a required detail when `อื่นๆ (โปรดระบุ)` is selected.
- Added active-DIS-only editing on the case detail page and a DIS queue filter for one question type. Existing cases without selections continue to load, close, and remain usable.
- Kept question-type metadata out of requester/non-DIS-admin views and queries, including direct property manipulation; fresh active-role checks reject revoked or inactive DIS writes.
- Extended case redaction to delete question-type selections and record `question_types`; restore-time re-redaction removes the same pivot rows and verifies the ledger.
- Added accessible checkbox grouping, question-type pills, Heroicons, responsive grid styling, and validation for unknown types, duplicate selections, maximum count, and missing “other” detail.

### Verification

- Focused [QuestionTypeFlowTest](./tests/Feature/QuestionTypeFlowTest.php): **5 passed, 32 assertions**.
- Focused [BackupFlowTest](./tests/Feature/BackupFlowTest.php): **5 passed, 17 assertions**, including restore re-application of question-type redaction.
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **67 passed, 335 assertions**.
- `docker exec pharmacy_dis_laravel-app-1 php artisan view:cache`: passed; migration `2026_12_04_000017_create_case_question_types_table` is **Ran, batch 9**.
- `docker compose build app`, `docker compose up -d app`, and `docker compose ps` passed; app serves `localhost:8080` and PostgreSQL is healthy on host port `55433`.
- Browser smoke used a synthetic local account/case: DIS queue filter returned one matching case, detail UI persisted three selections including “other” detail, and a 390px viewport reported `scrollWidth=375` with the filter and case visible. Fixture cleanup was verified at `users=0`, `cases=0`, and `question_type_rows=0` for the dedicated fixture.
- Original named volumes were re-inspected and preserved: `pharmacy_dis_laravel_pharmacy_dis_pgdata` and `pharmacy_dis_laravel_pharmacy_dis_storage`.

### Limitations and next gate

- The 20-type catalog is intentionally fixed in code; no admin workflow to add, rename, or remove question types is included.
- Queue filtering currently selects one type at a time; semantic search, combined tag/type reporting, and broader taxonomy management remain outside T15.
- Browser narrow-width coverage is simulated; no real-device matrix, screen-reader audit, slow-network check, or long-running stress harness was added.
- `git diff --check` still reports pre-existing trailing whitespace in `.taste-skill/direction.json`; it was not changed. Existing dirty-tree changes, local test data, PostgreSQL, and named volumes were preserved; no reset/clean or credential addition was performed.

### Continuation prompt

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
T15/#19 เสร็จและปิดแล้ว ตรวจ Issue #16 และ issue ที่ยังเปิดอยู่ก่อนเริ่ม ticket ใหม่
งานถัดไปที่พร้อมเริ่มคือ T16/#20 เรื่องรายการอ้างอิงแบบมีโครงสร้างในฉบับคำตอบหลัก; ยังไม่เริ่ม T16 ในรอบนี้
รักษา dirty tree, local PostgreSQL, named volumes และข้อมูลทดสอบเดิม ห้าม reset/clean และห้ามใส่ credential ลง source หรือเอกสาร
ก่อนสรุปให้รันทดสอบที่เหมาะสม อัปเดต Issue ที่เกี่ยวข้องด้วย scope, verification และข้อจำกัด แล้วปรับ HANDOFF.md
```

## T14 — Article revision keyword tags — 2026-12-04

T14 is complete. [GitHub Issue #18](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/18) was updated with scope, verification, and limitations, then closed as completed.

### Scope

- Added revision-scoped article keyword tags using the shared polymorphic tag store from T13. Existing tags can be suggested and new names are created with trimmed, case-insensitive canonical values.
- Added multiple-tag create/edit/remove controls to the article create and DIS revision editor flows. Saving a draft or approving a revision persists only that revision's selected tags; the published revision remains unchanged until approval.
- Added role-conditioned eager loading and rendering so members receive published tags only; draft/history/withdrawn/redacted article tags and tag suggestions are not exposed through member article pages or index results. Admin-only, inactive, and revoked-DIS accounts cannot open the private revision editor.
- Extended article redaction and backup re-redaction to detach tags from every revision and record the `keyword_tags` ledger field without removing shared tags still used by other cases/articles.
- Added feature coverage in [ArticleKeywordTagFlowTest](./tests/Feature/ArticleKeywordTagFlowTest.php) for multi-tag persistence, shared suggestions, draft isolation, create flow, active-DIS/admin/member authorization, and article redaction isolation.

### Verification

- Focused `ArticleKeywordTagFlowTest`: **5 passed, 23 assertions**.
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **61 passed, 301 assertions**.
- `docker compose build app`, `docker compose up -d app`, `docker compose ps`, and `php artisan view:cache`: passed; app serves `localhost:8080` and PostgreSQL is healthy on host port `55433`.
- Browser smoke used a synthetic active-DIS fixture: loaded a published article with two tags, added `digoxin`, saved a new draft revision, reloaded to verify revision-specific persistence, and checked desktop 1280px plus 375px viewport with no horizontal overflow. The synthetic user/article were removed and verified absent; two of the shared tag names remained only because they were still used elsewhere.
- Named volumes were re-inspected and preserved: `pharmacy_dis_laravel_pharmacy_dis_pgdata` and `pharmacy_dis_laravel_pharmacy_dis_storage`.

### Limitations and next gate

- No global tag rename, merge, delete, or tag administration workflow is included; tag search/reporting remains T18/#22.
- T15/#19 question-type multi-select, T16/#20 answer references, and T17/#21 article references were not started.
- Browser narrow-width coverage is simulated; no real-device matrix, screen-reader audit, slow-network check, or long-running stress harness was added.
- `git diff --check` still reports pre-existing trailing whitespace in `.taste-skill/direction.json`; it was not changed. Existing dirty-tree changes were preserved, with no reset/clean, credential addition, or volume replacement.

### Continuation prompt

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
T14/#18 เสร็จและปิดแล้ว ตรวจ Issue #16 และ issue ที่ยังเปิดอยู่ก่อนเริ่ม ticket ใหม่
งานถัดไปที่พร้อมเริ่มคือ T15/#19 เรื่องประเภทคำถามแบบเลือกได้หลายรายการและการกรองคิวเคส; ยังไม่เริ่ม T15 ในรอบนี้
รักษา dirty tree, local PostgreSQL, named volumes และข้อมูลทดสอบเดิม ห้าม reset/clean และห้ามใส่ credential ลง source หรือเอกสาร
ก่อนสรุปให้รันทดสอบที่เหมาะสม อัปเดต Issue ที่เกี่ยวข้องด้วย scope, verification และข้อจำกัด แล้วปรับ HANDOFF.md
```

## T16 — Structured answer references — 2026-12-04

T16 is complete. [GitHub Issue #20](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/20) was updated with scope, verification, and limitations, then closed as completed.

### Scope

- Added revision-scoped `case_answer_references` with required citation text, optional HTTP/HTTPS URL, stable ordering, and zero-to-many references.
- Added DIS-only add/remove/editor UI to the primary answer form; references save with draft/approved revisions and preserve approved revision isolation.
- Requesters receive only approved revisions/references for their own cases; admin-only, guest, inactive, and revoked DIS paths cannot cross boundaries. Stale saves remain blocked.
- Added redaction deletion/ledger field `references` and restore-time re-redaction cleanup so redacted citations/URLs are not restored.

### Verification

- Focused [AnswerReferenceFlowTest](./tests/Feature/AnswerReferenceFlowTest.php): **4 passed, 39 assertions**.
- Focused [BackupFlowTest](./tests/Feature/BackupFlowTest.php): **6 passed, 19 assertions**, including answer-reference restore re-redaction.
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **72 passed, 376 assertions**.
- `php artisan view:cache`: passed; migration `2026_12_04_000018_create_case_answer_references_table` is Ran, batch 10.
- Browser smoke used a synthetic local account/case: added multiple references, removed one, reloaded, and checked narrow viewport without horizontal overflow. Cleanup verified the dedicated fixture at zero.
- `docker compose ps` and named volume inspections passed; the existing PostgreSQL and storage volumes were preserved.
- Impeccable detector for the changed case view/CSS returned `[]`.

### Limitations and next gate

- References are revision-scoped and edited through the existing answer save flow; no separate case-level reference store or automatic extraction from rich text.
- URL policy is HTTP/HTTPS only; no citation style/bibliography parser or external link verification.
- Narrow viewport coverage is simulated; no real-device, screen-reader, slow-network, or stress harness.
- Existing dirty tree and local data preserved; no reset/clean, credential addition, or volume replacement. `git diff --check` remains limited by pre-existing trailing whitespace in `.taste-skill/direction.json`.

### Continuation prompt

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
T16/#20 เสร็จและปิดแล้ว ตรวจ Issue #16 และ issue ที่ยังเปิดอยู่ก่อนเริ่ม ticket ใหม่
งานถัดไปคือ T17/#21 เรื่องรายการอ้างอิงตามฉบับบทความและสถานะเผยแพร่; ยังไม่เริ่ม T17 ในรอบนี้
รักษา dirty tree, local PostgreSQL, named volumes และข้อมูลทดสอบเดิม ห้าม reset/clean และห้ามใส่ credential ลง source หรือเอกสาร
ก่อนสรุปให้รันทดสอบที่เหมาะสม อัปเดต Issue ที่เกี่ยวข้องด้วย scope, verification และข้อจำกัด แล้วปรับ HANDOFF.md
```

## T17 — Article revision references — 2026-12-04

T17 is complete. [GitHub Issue #21](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/21) was updated with scope, verification, and limitations, then closed as completed. Parent [Issue #16](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/16) was synced; T18/#22 was not started.

### Scope

- Added revision-scoped `article_references` through [ArticleReference.php](./app/Models/ArticleReference.php) and migration `2026_12_04_000019_create_article_references_table`, with required citation text, optional HTTP/HTTPS URL, stable ordering, and zero-to-many references.
- Added active-DIS-only multi-reference editors to [Articles/Create.php](./app/Livewire/Articles/Create.php) and [Articles/Show.php](./app/Livewire/Articles/Show.php), including server validation, stale revision protection, and member published-revision-only rendering in [article views](./resources/views/livewire/articles/).
- Added redaction ledger cleanup and restore-time re-redaction for references in [RedactionManager.php](./app/Services/RedactionManager.php) and [BackupManager.php](./app/Services/BackupManager.php).

### Verification

- Focused [ArticleReferenceFlowTest](./tests/Feature/ArticleReferenceFlowTest.php): **4 passed, 39 assertions**.
- Focused [BackupFlowTest](./tests/Feature/BackupFlowTest.php): **7 passed, 21 assertions**, including article-reference restore re-redaction.
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **77 passed, 417 assertions**.
- `php artisan view:cache` passed; migration `2026_12_04_000019_create_article_references_table` is **Ran, batch 11**.
- Browser smoke used synthetic DIS/member accounts: created a draft with two references, published it, created a draft-only third reference, confirmed members saw only the two published references, withdrew a separate synthetic article and confirmed the withdrawn UI state, and confirmed a 390px viewport had `scrollWidth=375` with no overflow. Synthetic article/revisions/references/users were cleaned and verified at zero.
- `/impeccable` detector for the changed article views/CSS returned `[]`. `docker compose ps` showed app up on `localhost:8080` and PostgreSQL healthy on host port `55433`; named volumes were preserved.

### Limitations and next gate

- References are revision-scoped; no case-level reference store, bibliography parser/style enforcement, or external-link verification is included.
- Browser narrow-width coverage is simulated; no real-device, screen-reader, slow-network, or stress harness was added.
- Existing dirty tree and local data were preserved. No reset/clean, credential addition, database cleanup outside the named synthetic fixture, or volume replacement was performed.
- `git diff --check` still reports pre-existing trailing whitespace in `.taste-skill/direction.json`; it was not changed.
- At the time of the T17 handoff, the next implementation gate was T18/#22; T18 evidence is recorded below.

### Continuation prompt

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
T17/#21 เสร็จและปิดแล้ว ตรวจ Issue #16 และ issue ที่ยังเปิดอยู่ก่อนเริ่ม ticket ใหม่
งานถัดไปคือ T18/#22 เรื่องค้นผ่านแท็กโดยแยกผลบทความและเคสตามสิทธิ์; ยังไม่เริ่ม T18 ในรอบนี้
รักษา dirty tree, local PostgreSQL, named volumes และข้อมูลทดสอบเดิม ห้าม reset/clean และห้ามใส่ credential ลง source หรือเอกสาร
ก่อนสรุปให้รันทดสอบที่เหมาะสม อัปเดต Issue ที่เกี่ยวข้องด้วย scope, verification และข้อจำกัด แล้วปรับ HANDOFF.md
```

## T18 — Tag-scoped article/case search — 2026-12-04

T18 is complete. [GitHub Issue #22](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/22) was updated with scope, verification, and limitations, then closed as completed. Parent [Issue #16](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/16) was synced; T19/#23 remains open and was not started.

### Scope

- Added [KeywordTagSearch.php](./app/Services/KeywordTagSearch.php) as the shared server-side query boundary for tag results. Active DIS users receive non-redacted articles from the latest revision plus non-redacted cases in separate result groups; members and admin/requester accounts without DIS receive only non-redacted articles whose tag belongs to the currently published revision.
- Added persistent `/tags/{tag}` route and [Tags/Show.php](./app/Livewire/Tags/Show.php) with a permission-aware empty state. A member opening a case-only/private tag does not receive the tag name, case heading, case count, subject, or snippet.
- Updated [KeywordTagManager.php](./app/Services/KeywordTagManager.php) suggestions to apply the same visibility boundary, including published-revision matching for members and withdrawal/redaction filtering for active DIS. Existing article/case tag chips now link to the persistent tag results page without nested interactive links.
- Added [TagSearchFlowTest.php](./tests/Feature/TagSearchFlowTest.php) covering member/DIS/admin-no-DIS visibility, separate article/case groups, case-only tag and suggestion redaction, published-revision stability until approval, redaction, withdrawal, and DIS-role revocation.

### Verification

- Focused tag suites: **15 passed, 86 assertions** across [TagSearchFlowTest.php](./tests/Feature/TagSearchFlowTest.php), [ArticleKeywordTagFlowTest.php](./tests/Feature/ArticleKeywordTagFlowTest.php), and [KeywordTagFlowTest.php](./tests/Feature/KeywordTagFlowTest.php).
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **82 passed, 449 assertions**.
- `docker exec pharmacy_dis_laravel-app-1 php artisan view:cache`: passed.
- Browser smoke: active DIS clicked an article tag and saw separate `บทความ` and `เคส` groups; member saw the published article only and no case group; member case-only tag opened a generic empty state without tag/case leakage. Narrow viewport checks passed at 375px and 390px with `scrollWidth === clientWidth`; no horizontal overflow.
- Impeccable detector for changed tag/article/case views and [modern-ui.css](./resources/css/modern-ui.css) returned `[]`.
- Synthetic browser fixture cleanup was verified at `0 users | 0 articles | 0 cases | 0 tags`. `docker compose ps` showed app up on `localhost:8080` and PostgreSQL healthy on host port `55433`; named PostgreSQL/storage volumes were preserved.

### Limitations and next gate

- Tag results use the existing synchronous list pattern without pagination, ranking, synonym expansion, or full-text indexing; large tag result sets will need a later performance slice.
- Browser narrow-width coverage is simulated; no real-device, screen-reader, slow-network, or long-running stress harness was added.
- Existing dirty-tree changes and local data were preserved. No reset/clean, credential addition, database cleanup outside the named synthetic fixture, or volume replacement was performed. `git diff --check` remains limited by pre-existing trailing whitespace in `.taste-skill/direction.json`.
- T19/#23 is the next gate for final Post-MVP acceptance; it was not started.

### Continuation prompt

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
T18/#22 เสร็จและปิดแล้ว ตรวจ Issue #16 และ issue ที่ยังเปิดอยู่ก่อนเริ่ม ticket ใหม่
งานถัดไปคือ T19/#23 เรื่องตรวจรับ Post-MVP tags ประเภทคำถาม และอ้างอิง; ยังไม่เริ่ม T19 ในรอบนี้
รักษา dirty tree, local PostgreSQL, named volumes และข้อมูลทดสอบเดิม ห้าม reset/clean และห้ามใส่ credential ลง source หรือเอกสาร
ก่อนสรุปให้รันทดสอบที่เหมาะสม อัปเดต Issue ที่เกี่ยวข้องด้วย scope, verification และข้อจำกัด แล้วปรับ HANDOFF.md
```

## T19 — Post-MVP acceptance gate — 2026-12-04

T19/#23 เสร็จแล้ว เป็น final acceptance gate ของงาน Post-MVP tags, ประเภทคำถาม และ references หลังตรวจรับกับ runtime จริงและ cleanup fixture แล้ว GitHub Issue #23 และ parent #16 ถูกอัปเดตพร้อมหลักฐานและปิดตาม completion rule ใน AGENTS.md

### Scope

- เพิ่ม [docs/post-mvp-acceptance.md](./docs/post-mvp-acceptance.md) เป็น matrix ที่ผูก user stories ทั้ง 9 ข้อของ #16 กับ feature tests, browser smoke และ runtime evidence รวมถึงเกณฑ์รับงาน #23 ทั้ง 7 ข้อ
- เพิ่ม regression ใน [tests/Feature/BackupFlowTest.php](./tests/Feature/BackupFlowTest.php) ให้ restore/re-redaction ลบ keyword-tag metadata ของทั้ง case และ article ได้ พร้อมบันทึก redaction ledger; ไม่ทำให้ reference ที่มีอยู่กลับมาในฐานข้อมูลที่ restore
- ตรวจ browser workflow ด้วยบัญชีสังเคราะห์: DIS สร้าง/เผยแพร่ article, สร้าง/รับเคส, เลือก question types หลายรายการและ `อื่นๆ`, เพิ่ม/เลือก/ถอด tags, เพิ่ม/แก้/ถอด references, save/reload/approve; เปิด tag results เห็นกลุ่มบทความ/เคสแยกกัน
- ตรวจ requester/member/admin ที่ไม่มี DIS: member และ admin เห็นเฉพาะบทความที่เผยแพร่, ไม่เห็น case-only result และ direct `/cases/{id}` ได้ 403; สิทธิ์ DIS เห็นทั้งสองกลุ่มตามขอบเขต
- ตรวจ cleanup เฉพาะ fixture prefix `T19`/`t19` แล้วไม่เหลือ users, articles, cases หรือ tags ของ fixture (`0 | 0 | 0 | 0`)

### Verification

- `docker exec pharmacy_dis_laravel-app-1 php artisan test tests/Feature/BackupFlowTest.php`: **8 passed, 23 assertions**
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **83 passed, 451 assertions**
- `docker exec pharmacy_dis_laravel-app-1 php artisan view:cache`: passed
- `docker exec pharmacy_dis_laravel-app-1 php artisan migrate:status`: migrations through `2026_12_04_000019_create_article_references_table` are `Ran`
- Browser narrow checks at 375px and 390px returned `scrollWidth === clientWidth`; no horizontal overflow. The tag page showed separate `บทความ` and `เคส` groups for DIS, while member/admin-no-DIS saw no private case group.
- Real PostgreSQL 16 concurrency probe used two independent worker processes against the Docker database: insert results `1` and `0`, same tag id, final normalized row count `1`. This is not a SQLite race claim.
- Existing T11 runtime backup evidence remains valid: encrypted bundle, separate PostgreSQL restore, storage checksum, current/historical ledger re-redaction, and fail-closed invalid/orphan ledger checks. T19 adds the keyword-tag restore regression.
- `docker compose ps` remained app up on `localhost:8080` and PostgreSQL healthy on host port `55433`; named volumes `pharmacy_dis_laravel_pharmacy_dis_pgdata` and `pharmacy_dis_laravel_pharmacy_dis_storage` were inspected and preserved.

### Limitations and handoff

- Browser coverage is simulated and does not replace real-device, screen-reader, slow-network, stress, or production restore drills.
- Tag results retain the current synchronous, unpaginated behavior; ranking, synonyms, full-text indexing, and external-link verification remain outside this ticket.
- Production backup operation still requires operator-managed external storage, key management, restore database, scheduler, LAN/VPN/HTTPS, and RPO drills.
- Dirty tree was preserved. `git diff --check` still reports only pre-existing trailing whitespace in `.taste-skill/direction.json`; no reset/clean or credential changes were made.
- Issue #1 remains OPEN as the MVP parent tracker; #16 and #23 are CLOSED after T19 acceptance. Do not start another ticket from this handoff without a new request.

### Continuation prompt

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
T19/#23 ตรวจรับ Post-MVP ครบแล้ว; GitHub Issue #23 และ parent #16 ปิดพร้อม evidence แล้ว และ Issue #1 ยังคง OPEN เป็น parent tracker
ห้าม reset/clean; รักษา dirty tree, local PostgreSQL, named volumes และข้อมูลทดสอบเดิม; ห้ามใส่ credential ลง source หรือเอกสาร
หากมีงานใหม่ให้สร้าง/ยืนยัน issue และเกณฑ์รับงานก่อนเริ่ม ticket ถัดไป
```

## UI — Case detail and article creation redesign — 2026-12-04

งานปรับปรุง UI/UX ตาม `/impeccable` เสร็จแล้ว และอัปเดต [GitHub Issue #1](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/1) พร้อม scope, verification และข้อจำกัดแล้ว โดยยังไม่ปิด parent issue

### Scope

- ใช้ทิศทาง **Clinical calm** พร้อมบันทึก product truth ใน [PRODUCT.md](./PRODUCT.md): แยก section ของ `/cases/{id}` และ `/articles/create`, ลด card clutter, ปรับ hierarchy/spacing, responsive layout, focus state และ Heroicons
- ปรับ keyword tags เป็น tags-input แบบ removable chips รองรับ Enter/comma และ suggestions โดยอิง interaction จาก [use-bootstrap-tag demo](https://use-bootstrap-tag.js.org/demo.html) แต่ไม่เพิ่ม external runtime dependency
- ปรับประเภทคำถามในเคสเป็น accessible multiple-selection combobox แสดงค่าที่เลือกเป็น chips และคง server-side validation/persistence เดิม
- เพิ่ม toast success/error สำหรับบันทึกฉบับร่าง/อนุมัติ; validation error จะ smooth-scroll และ focus field/editor แรกที่ไม่ผ่าน; กรณี redirect ของบทความใช้ session flash toast
- แก้ race ระหว่าง tag input กับ `wire:model` debounce ด้วยการส่งค่าที่ trim แล้วตรงเข้า `addTag(value)` และแก้ hidden combobox menu ไม่ให้บังปุ่มบันทึก
- เพิ่ม regression assertions ใน [ArticleFlowTest.php](./tests/Feature/ArticleFlowTest.php) และ [CaseFlowTest.php](./tests/Feature/CaseFlowTest.php) สำหรับ session/event feedback

### Files

- [resources/views/livewire/cases/show.blade.php](./resources/views/livewire/cases/show.blade.php)
- [resources/views/livewire/articles/create.blade.php](./resources/views/livewire/articles/create.blade.php)
- [resources/js/app.js](./resources/js/app.js)
- [resources/css/modern-ui.css](./resources/css/modern-ui.css)
- [resources/views/components/layouts/auth.blade.php](./resources/views/components/layouts/auth.blade.php)
- [app/Livewire/Cases/Show.php](./app/Livewire/Cases/Show.php)
- [app/Livewire/Articles/Create.php](./app/Livewire/Articles/Create.php)

### Verification

- `docker compose build app`: passed; `docker compose up -d app`: app recreated while DB remained healthy
- `docker exec pharmacy_dis_laravel-app-1 php artisan view:cache`: passed
- `docker exec pharmacy_dis_laravel-app-1 php artisan test`: **83 passed, 454 assertions**
- `/impeccable` detector for the changed views/CSS/JS: `[]`
- Browser smoke: `/articles/create` draft save showed success toast and redirected; `/cases/28` synthetic QA case showed `Identification` + `Availability` chips, success toast after save, and error toast plus focused Quill editor after empty approval; 375px viewport checks for both routes returned `scrollWidth === clientWidth`
- Temporary synthetic UI QA account/article/case were deleted and verified as `user=0 case=0 article=0`
- `docker compose ps`: app up on `localhost:8080`, PostgreSQL healthy on `55433`
- Existing named volumes `pharmacy_dis_laravel_pharmacy_dis_pgdata` and `pharmacy_dis_laravel_pharmacy_dis_storage` were inspected and preserved

### Limitations

- Browser coverage is local simulated desktop/mobile viewport coverage; no real-device, screen-reader, slow-network, or stress certification was performed
- Tags remain server-backed and synchronous; no external tags library was added
- Existing dirty tree and local data were preserved; no reset/clean or credential changes were made. `git diff --check` still reports pre-existing trailing whitespace in `.taste-skill/direction.json`

### Continuation prompt

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
UI redesign ของ /cases/{id} และ /articles/create เสร็จและอัปเดต Issue #1 แล้ว; ตรวจ dirty tree และ runtime ก่อนรับงานใหม่
ห้าม reset/clean; รักษา local PostgreSQL, named volumes และข้อมูลทดสอบเดิม; ห้ามใส่ credential ลง source หรือเอกสาร
```

## GitHub Pages JSON demo — Issue #67 — 2026-12-12

- Added a separate static demo under `demo/`; it does not change Laravel Blade/Livewire/routes, connect to PostgreSQL, or use the Cloud database.
- Added synthetic JSON data, privacy validation, a Vite hash-router SPA, runtime-parity styles, responsive pages, and read-only interactions for the main Pharmacy DIS routes.
- Added [`.github/workflows/deploy-demo.yml`](.github/workflows/deploy-demo.yml) to build/deploy `demo/dist` at `/Pharmacy_DIS_Laravel/`; README documents local preview and limitations.
- Verification passed: data validation (`12 articles`, `4 news`, `8 cases`, `0 forbidden matches`), Vite build, desktop/mobile browser smoke, login guard/logout, filters, pagination, graph links, dashboard filter, and contained history-table overflow.
- `npm ci --prefix demo` hit a Windows EPERM on a locked existing native module; build and validation passed from the existing install. Commit `355a80c` was pushed to `master`, the repository was made public with user approval, and GitHub Pages workflow run `48948024934` completed successfully.
- Live demo: `https://napatchouli.github.io/Pharmacy_DIS_Laravel/`. Deployed browser smoke verified login guard, `/home`, `/dashboard`, `/graph`, `/history`, logout, and zero horizontal overflow at the tested viewport.

### Demo continuation prompt

```text
ทำงานต่อใน D:\Project\Pharmacy_DIS_laravel
อ่าน AGENTS.md, SPEC.md, CONTEXT.md, doc.md และ HANDOFF.md ก่อนเริ่ม
Issue #67 implementation, push, Pages workflow, and deployed browser QA are complete; inspect the live URL and current git status before making follow-up changes
รัน npm ci และ npm run validate:data / npm run build ใน demo บน clean environment หากมีการแก้ไขเดโม และตรวจ Pages artifact ที่ /Pharmacy_DIS_Laravel/
อัปเดต Issue #67 เฉพาะเมื่อมี follow-up scope ใหม่; issue เดิมปิดแล้วหลัง acceptance ครบ
อย่าแก้ Laravel production routes/Blade/database และอย่าใส่ credential หรือข้อมูลบุคคลลง demo
```
