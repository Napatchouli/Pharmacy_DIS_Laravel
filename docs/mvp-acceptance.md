# T12 — MVP acceptance matrix

ตรวจรับบนเครื่องพัฒนาเมื่อ 2026-12-04 โดยใช้ข้อมูลสังเคราะห์เท่านั้น ระบบที่ใช้ตรวจคือ Docker Compose เดิมของโปรเจค และไม่ติดตั้งบนเซิร์ฟเวอร์โรงพยาบาลจริง

## Automated and runtime evidence

| เกณฑ์ | ผล | หลักฐาน |
| --- | --- | --- |
| AC01 สมัครโดยไม่ใช้อีเมลและเริ่มเป็น requester; บทบาทที่สมัครเองไม่ถูกยกระดับ | ผ่าน | [AuthFlowTest](../tests/Feature/AuthFlowTest.php) ครอบคลุม register/login/password validation และ `User` จำกัดข้อมูลที่รับเข้า; การจัดการ role อยู่เฉพาะ Admin path |
| AC02 หน้าธุรกิจของ guest ต้องผ่าน login | ผ่าน | [ExampleTest](../tests/Feature/ExampleTest.php), [ArticleFlowTest](../tests/Feature/ArticleFlowTest.php) และ browser direct-route smoke redirect ไป `/login` |
| AC03 รหัสเริ่มต้น/ชั่วคราวต้องเปลี่ยนและ session เดิมใช้ต่อไม่ได้ | ผ่าน | [AuthFlowTest](../tests/Feature/AuthFlowTest.php) ตรวจ install admin, reset password, `must_change_password` และ `session_version` |
| AC04 suspend/reactivate เก็บประวัติและ block session เดิม | ผ่าน | [AuthFlowTest](../tests/Feature/AuthFlowTest.php) ตรวจ audit และ session block หลัง suspend/reactivate |
| AC05 ถอน DIS มีผลกับงานถัดไป; Admin ที่ไม่มี DIS อ่านเคสไม่ได้ | ผ่าน | [CaseFlowTest](../tests/Feature/CaseFlowTest.php) ตรวจ role revocation/search และ admin-without-DIS isolation |
| AC06 ป้องกันการ suspend/demote Admin คนสุดท้าย | ผ่าน | [AuthFlowTest](../tests/Feature/AuthFlowTest.php) ตรวจ last-admin guard; [Users.php](../app/Livewire/Admin/Users.php) ใช้ transaction และ `lockForUpdate` กับชุด active admin |
| AC07 requester เห็นเฉพาะเคสของตัวเอง รวม search/URL/file | ผ่าน | [CaseFlowTest](../tests/Feature/CaseFlowTest.php), [AttachmentFlowTest](../tests/Feature/AttachmentFlowTest.php) และ route guard |
| AC08 lifecycle เคส, รับงานได้คนเดียว, ตอบ/ปิด/เปิดกลับ | ผ่าน | [CaseFlowTest](../tests/Feature/CaseFlowTest.php) ตรวจ accept race, persistent messages, primary answer และ close/reopen |
| AC09 ถอน/ระงับ DIS แล้วเคส in-progress กลับคิวพร้อม history | ผ่าน | [CaseFlowTest](../tests/Feature/CaseFlowTest.php) ตรวจ role removal และ suspended DIS requeue |
| AC10 editor persistence/formatting และการใช้งานหลายขนาดจอ | ผ่าน | [ArticleFlowTest](../tests/Feature/ArticleFlowTest.php) ตรวจ revision; browser smoke ที่ 1280px บันทึกร่างแล้ว reload พบเนื้อหาเดิม และตรวจ toolbar/controls ที่ 375px กับ 768px |
| AC11 revision metadata และ stale write | ผ่าน | [CaseFlowTest](../tests/Feature/CaseFlowTest.php), [ArticleFlowTest](../tests/Feature/ArticleFlowTest.php) ตรวจ stale answer/article revision |
| AC12 ปิดเคสไม่เผยแพร่บทความอัตโนมัติ | ผ่าน | [CaseFlowTest](../tests/Feature/CaseFlowTest.php) และ [ArticleFlowTest](../tests/Feature/ArticleFlowTest.php) ใช้ lifecycle/model/route แยกกัน; ไม่มีเส้นทางที่แปลงเคสเป็นบทความอัตโนมัติ |
| AC13 self-approval และ visibility ของ draft/published/member | ผ่าน | [ArticleFlowTest](../tests/Feature/ArticleFlowTest.php) ตรวจ self-approve, member visibility และ draft revision |
| AC14 withdraw article ปิด content/history/files จาก direct access | ผ่าน | [ArticleFlowTest](../tests/Feature/ArticleFlowTest.php), [AttachmentFlowTest](../tests/Feature/AttachmentFlowTest.php) และ browser redaction smoke |
| AC15 attachment type/size/count/access | ผ่าน | [AttachmentFlowTest](../tests/Feature/AttachmentFlowTest.php) ตรวจชนิดไฟล์, ขนาด, จำนวน และ requester/DIS access; browser smoke ตรวจข้อความ constraint บน create forms |
| AC16 redaction current/history/search/notification/direct file | ผ่าน | [RedactionFlowTest](../tests/Feature/RedactionFlowTest.php) ตรวจ current/history/search/notification/file URL และ stale write; browser smoke ยืนยัน content เปลี่ยนเป็น `[ข้อมูลถูกปกปิด]` |
| AC17 Thai/English search, filter และ revocation | ผ่าน | [CaseFlowTest](../tests/Feature/CaseFlowTest.php), [ArticleFlowTest](../tests/Feature/ArticleFlowTest.php); browser tablet search `Browser` ได้ผลลัพธ์เฉพาะบทความที่เผยแพร่ |
| AC18 in-app notifications, scope และ urgency disclaimer | ผ่าน | [NotificationFlowTest](../tests/Feature/NotificationFlowTest.php) และ browser `/notifications` ตรวจข้อความ scope/ไม่รับประกัน SLA |
| AC19 encrypted database/file backup และ restore แยก | ผ่าน | [BackupFlowTest](../tests/Feature/BackupFlowTest.php), runtime evidence ใน [HANDOFF.md](../HANDOFF.md) และ [backup-restore.md](./backup-restore.md) |
| AC20 historical restore ต้อง re-redact ด้วย current ledger และ fail-closed | ผ่าน | runtime T11: historical bundle + newer ledger ได้ `ready` หลัง re-redaction; invalid/orphan ledger คง `blocked` ตาม [HANDOFF.md](../HANDOFF.md) และ [backup-restore.md](./backup-restore.md) |
| AC21 Docker/docs/RPO 24h/no real credentials | ผ่าน | `docker compose ps`, named-volume inspection, full test suite, [README.md](../README.md), [backup-restore.md](./backup-restore.md); ใช้ synthetic fixtures และลบหลัง QA |

## Verification run

```text
docker compose ps
docker exec pharmacy_dis_laravel-app-1 php artisan test
```

ผลล่าสุด: **51 tests passed, 247 assertions**.

Browser smoke ใช้ localhost และบัญชี/ข้อมูลสังเคราะห์ชั่วคราวที่ลบแล้ว:

- desktop 1280px: login, requester create/read/close case, notifications, article editor save/reload, article redaction, admin account table และ toggle confirmation
- mobile viewport 375px: responsive admin data-table/toggles และ case flow
- tablet viewport 768px: article search, editor toolbar, case/article attachment controls และ notifications
- unauthenticated direct requests ไป `/admin/users`, `/cases`, `/articles`, `/notifications` ถูก redirect ไป `/login`

## ข้อจำกัดและสิ่งที่ต้องเตรียมก่อน production

- viewport smoke เป็นการจำลองขนาดจอ ไม่ใช่ real-device matrix; ยังไม่ได้ทดสอบ screen reader จริง, browser หลายค่าย หรือ network ที่ช้า
- browser smoke ตรวจ attachment control/ข้อจำกัดและ server integration ตรวจการ upload จริง; ยังไม่ได้ทำ file-picker upload ซ้ำใน browser ทุกชนิด
- T11 ใช้ external destination, restore database, key file และ redaction ledger ที่ operator จัดเตรียมเอง; RPO ที่ยอมรับคือไม่เกิน 24 ชั่วโมงเมื่อ backup รายวันทำงานตามปกติ
- ต้องเตรียม server, LAN/VPN/HTTPS, external backup storage, key management, scheduler runner, ช่องทางติดต่อเคสเร่งด่วน และผู้รับผิดชอบทดสอบ restore ก่อนติดตั้งจริง
- ไม่ใส่ password, encryption key, token หรือ credential จริงใน source, เอกสาร, Git หรือ fixture ที่ส่งมอบ
