# T19 — Post-MVP acceptance matrix

ตรวจรับเมื่อ 2026-12-04 บน Docker Compose local เท่านั้น โดยใช้ข้อมูลและบัญชีสังเคราะห์ ไม่ใช่การติดตั้ง production

## Matrix ของ Issue #16

| User story | ผลตรวจรับ | หลักฐาน |
| --- | --- | --- |
| 1. สร้าง/เลือกแท็กเดิม | ผ่าน | `KeywordTagFlowTest`, `ArticleKeywordTagFlowTest`, browser DIS สร้างแท็กบทความแล้วเลือกแท็กเดิมในเคส; PostgreSQL race probe คืน id เดียวและเหลือ 1 normalized row |
| 2. เพิ่ม/ถอดหลายแท็ก | ผ่าน | `KeywordTagFlowTest`, `ArticleKeywordTagFlowTest`, browser เพิ่มสองแท็กในเคสและถอดหนึ่งแท็กบนจอ 375px |
| 3. ค้นแท็กแยกเคส/บทความ | ผ่าน | `TagSearchFlowTest`, browser DIS เปิด `/tags/{tag}` เห็นกลุ่ม `บทความ` และ `เคส` แยกกัน; ผลไม่ล้นแนวนอนที่ 375px |
| 4. เลือกหลายประเภท/กรองคิว | ผ่าน | `QuestionTypeFlowTest`, browser DIS เลือก `Identification`, `Interaction` และกรอง/โหลดกลับตาม suite เดิม |
| 5. รายละเอียด “อื่นๆ” และเคสเดิม | ผ่าน | `QuestionTypeFlowTest`, browser บันทึกรายละเอียด `อื่นๆ`; regression เดิมยืนยันเคสที่ไม่มีประเภทปิดได้ |
| 6. เพิ่ม/แก้/ถอดอ้างอิงฉบับที่กำลังแก้ | ผ่าน | `AnswerReferenceFlowTest`, `ArticleReferenceFlowTest`, browser เพิ่มสองรายการ แก้หนึ่งรายการ ถอดหนึ่งรายการ แล้ว reload |
| 7. ผู้ถามเห็นอ้างอิงคำตอบที่อนุมัติ | ผ่าน | `AnswerReferenceFlowTest` ตรวจ approved-only และขอบเขต requester |
| 8. สมาชิกเห็นแท็ก/อ้างอิงฉบับเผยแพร่ | ผ่าน | `TagSearchFlowTest`, `ArticleKeywordTagFlowTest`, `ArticleReferenceFlowTest`; browser member เห็นบทความอย่างเดียว ไม่เห็นเคส |
| 9. ร่างไม่เปลี่ยนฉบับเผยแพร่จนอนุมัติ | ผ่าน | `ArticleKeywordTagFlowTest`, `ArticleReferenceFlowTest`, `ArticleFlowTest`, `TagSearchFlowTest` |

## Matrix ของเกณฑ์รับงาน #23

| เกณฑ์ | ผลตรวจรับ | หลักฐานจริง |
| --- | --- | --- |
| 1. matrix ครบ | ผ่าน | ตารางนี้เชื่อม user stories ทั้ง 9 ข้อกับ tests และ browser/runtime evidence |
| 2. browser workflow desktop/จอแคบ | ผ่าน | browser smoke สร้าง/เลือก/ถอดแท็ก, multi-select question types + other detail, references, save/reload/approve และ tag results; viewport 375/390px ไม่มี horizontal overflow |
| 3. role/direct URL/suggestions/counts/revision/revocation | ผ่าน | `TagSearchFlowTest`, `KeywordTagFlowTest`, `QuestionTypeFlowTest`, `AnswerReferenceFlowTest`, `ArticleReferenceFlowTest`; browser DIS/member/admin-no-DIS; member/admin direct `/cases/27` ได้ 403 และ tag results ไม่มี case group |
| 4. PostgreSQL concurrency/stale redaction | ผ่าน | worker สอง process บน PostgreSQL 16 จริง: insert results `1/0`, id เดียวกัน, final count `1`; stale/redaction assertions อยู่ใน feature suites; backup restore tag metadata regression อยู่ใน `BackupFlowTest` |
| 5. backup/restore/re-redaction/fail-closed | ผ่าน | T11 runtime evidence ใน [HANDOFF.md](../HANDOFF.md) ยืนยัน encrypted bundle, separate PostgreSQL restore, storage checksum, current-ledger re-redaction, historical bundle และ blocked invalid/orphan ledger; T19 เพิ่ม regression สำหรับ case/article keyword-tag re-redaction และ existing reference tests |
| 6. full Laravel suite/regressions/cleanup | ผ่าน | `docker exec pharmacy_dis_laravel-app-1 php artisan test`: 83 passed, 451 assertions; `view:cache` passed; browser fixture cleanup verified at zero |
| 7. handoff/parent/issue state | ผ่านเมื่อ handoff และ GitHub update รอบนี้เสร็จ | ปรับ [HANDOFF.md](../HANDOFF.md), อัปเดต/ปิด #23 และ sync parent #16 หลัง verification |

## Verification record

- Runtime: app `localhost:8080` up; PostgreSQL 16 healthy on host port `55433`.
- Data safety: named volumes `pharmacy_dis_laravel_pharmacy_dis_pgdata` and `pharmacy_dis_laravel_pharmacy_dis_storage` preserved; dirty tree preserved; no reset/clean, credential addition, or production deployment.
- Browser fixture: temporary synthetic users/articles/case/tags were removed after smoke; no fixture credential was saved in source or documentation.
- UI quality: changed views/CSS were checked with `/impeccable` detector and returned `[]`.

## Limitations

- Tag results remain synchronous and unpaginated; no ranking, synonym expansion, or semantic/full-text search.
- Viewport checks are simulated; no real-device, screen-reader, slow-network, or long-running load harness.
- Backup/restore production operation still needs operator-provisioned external storage, key management, separate restore database, scheduler runner, LAN/VPN/HTTPS, and RPO/restore drills.
