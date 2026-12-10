# Case reading UX — ข้อสรุปที่ยืนยันแล้ว

สถานะ: ผู้ใช้ยืนยัน Q1–Q7 จาก grill-with-docs วันที่ 2026-12-05; ยังไม่ได้พัฒนาหรือทดสอบการเปลี่ยนแปลงนี้

ติดตามงาน: [GitHub Issue #32](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/32) — ready-for-agent; คง OPEN จนตรวจรับ implementation ครบ

## Implementation tickets

| Ticket | ขอบเขตที่ส่งมอบ | Blocked by |
| --- | --- | --- |
| [T27 / #33](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/33) | Actions ด้านบนและย้อนกลับพร้อมตัวกรอง | ไม่มี |
| [T28 / #34](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/34) | กลุ่มเนื้อหา หัวข้อ urgency และ metadata popover | ไม่มี |
| [T29 / #35](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/35) | ผู้ตอบและเวลาอนุมัติล่าสุดในรายการเคส | ไม่มี |
| [T30 / #36](https://github.com/Napatchouli/Pharmacy_DIS_Laravel/issues/36) | ตรวจรับรวม browser/security/regression และส่งมอบ | T27, T28, T29 |

ทุก Ticket เป็น native sub-issue ของ #32 และ T30 มี native blocked-by ทั้งสาม Ticket; ยังไม่เริ่ม implementation การแก้ view ร่วมกันควรประสาน diff แม้ไม่มี functional dependency

ใช้เพิ่มเติมจาก [SPEC](../SPEC.md) และ [คำศัพท์](../CONTEXT.md) โดยคง authorization, audit, revision, redaction และ attachment contracts เดิม

## ขอบเขตและข้อสรุป

### 1. หัวข้อและกลุ่มเนื้อหา

- หน้า `/cases/{id}` ใช้หัวข้อคำถาม คำตอบ และแหล่งอ้างอิงแบบพื้นหลังทึบตาม urgency ของเคส: normal สีเขียว / urgent สีแดง ตัวอักษรขาว พร้อมข้อความบอกความเร่งด่วน ไม่อาศัยสีอย่างเดียว
- พื้นเนื้อหายังคงอ่านยาวได้ ไม่ใช้สีทึบครอบทั้งเนื้อหา
- เรียงกลุ่ม: (1) คำถาม → คำตอบ → แหล่งอ้างอิง (2) ประเภทคำถาม + Keyword tags (3) บทสนทนา
- แต่ละหัวข้อแยกชัดเจน; ประเภทคำถามกับ tags วางคู่กันบน desktop และเรียงลงบนมือถือ เฉพาะทีม DIS ตามสิทธิ์เดิม
- คงบริบทคำถาม ไฟล์แนบ editor และประวัติฉบับคำตอบในกลุ่มที่เกี่ยวข้อง พร้อมขอบเขต draft/approved เดิม
- นำประวัติการรับงานออกจากหน้าจอเท่านั้น ไม่ลบหรือหยุดบันทึก audit events
- คำตอบ/อ้างอิงที่ยังไม่มีข้อมูลมี empty state โดยไม่สร้างเนื้อหาเทียมหรือเปิดเผยร่างแก่ผู้ถาม

### 2. Actions ด้านบนขวา

- ข้อกำหนด “ซ่อนเคส” ด้านล่างเป็นข้อสรุปเดิม ส่วนที่เกี่ยวกับคำสั่งทั้งเคสให้ใช้ [ข้อกำหนดลบคำถามฉบับใหม่](./case-deletion-and-badges.md) แทนเมื่อฟีเจอร์ใหม่เปิดใช้

- มี 4 actions ตามลำดับ: รับงาน / ปิดเคส / ย้อนกลับ / ซ่อนเคส ทุกปุ่มมี Blade Heroicon และข้อความ
- รับงาน: ปุ่มพื้นทึบ เฉพาะ DIS เมื่อ pending และยังไม่มีผู้รับผิดชอบ ตาม server guard เดิม
- ปิดเคส: ผู้ถามหรือ DIS เมื่อเคสยังไม่ปิดและไม่ถูกปกปิด ตาม contract เดิม
- ย้อนกลับ: กลับรายการเคสโดยรักษาคำค้น/ตัวกรองที่เข้ามาจากรายการ; หากเปิดตรงหรือมาจากแจ้งเตือน fallback ไป `/cases` ไม่ใช้ arbitrary return URL
- ซ่อนเคส: เปลี่ยนชื่อปุ่มจากปกปิดข้อมูลเคสเท่านั้น ยังคง redaction เดิม เฉพาะ DIS และกู้กลับจากหน้าจอไม่ได้
- Confirmation ของซ่อนเคสต้องอธิบายชัดว่าแทนที่เนื้อหา ปกปิดบทสนทนา/คำตอบ/ประวัติที่เกี่ยวข้อง และเพิกถอนไฟล์ ไม่ใช่แค่ซ่อนรายการ
- ไม่เพิ่มสิทธิ์ใหม่ ไม่เพิ่ม soft-hide/restore และไม่เปลี่ยนการเปิดเคสกลับผ่านข้อความตาม workflow เดิม
- มือถืออนุญาตให้กลุ่มปุ่มขึ้นบรรทัดใหม่; คง toast หลัง persistence และป้องกัน duplicate submission

### 3. ผู้ตอบในรายการเคส

- ใน `dis-case-row-content` แสดงผู้ถาม พร้อมผู้เขียนคำตอบฉบับอนุมัติล่าสุดและเวลาอนุมัติ ทั้งมุมมองผู้ถามและ DIS โดยคงเวลาส่งเดิม
- ผู้ตอบไม่ใช่ผู้รับผิดชอบหลักหรือผู้ส่งข้อความล่าสุด และไม่ใช้ metadata ของร่างที่ยังไม่ส่ง
- หากยังไม่มีฉบับอนุมัติ แสดง “ยังไม่มีคำตอบ”
- Metadata ต้องผ่านขอบเขต case/revision visibility และ redaction เดิม ห้ามรั่วเนื้อหาหรือ metadata ที่ถูกปกปิด; หลีกเลี่ยง N+1 เมื่ออ่านรายการ

### 4. ข้อมูลเคสแบบ popover

- นำ aside เดิมออก แล้วย้ายระดับความเร่งด่วน ผู้ถาม และผู้รับผิดชอบหลักไป popover ที่ไอคอน chat bubble ข้างหัวข้อคำถาม
- ไอคอนเป็นปุ่ม accessible name “ข้อมูลเคส”; hover หรือ keyboard focus แสดง และ click/tap เปิด–ปิดได้
- Escape/คลิกภายนอกปิด ใช้งาน pointer เคลื่อนเข้าเนื้อหา popover ได้ ไม่บังข้อความหรือหลุด viewport
- คืนโฟกัสอย่างเหมาะสมเมื่อปิดด้วยคีย์บอร์ด; ไม่ใช้ hover-only interaction หรือสีเป็นข้อมูลช่องทางเดียว

## เกณฑ์ตรวจรับ

- [ ] Desktop/mobile: ลำดับสามกลุ่มถูกต้อง หัวข้อสามส่วนเป็นสีตรง urgency contrast อ่านได้ ไม่มี overflow
- [ ] สถานะ pending/assigned/answered/closed/redacted และ requester/DIS/Admin-no-DIS แสดงและดำเนิน actions ตามสิทธิ์เดิม
- [ ] รับงาน/ปิดเคส/redaction คง server guards, race protection, persistence, toast และ audit; ซ่อนเคสมีข้อความยืนยันผลกระทบครบ
- [ ] ประวัติการรับงานไม่แสดง แต่ events เดิมและการสร้าง events ใหม่ยังอยู่; ประวัติคำตอบ/editor/ไฟล์ยังใช้งานตามสิทธิ์
- [ ] รายการเคสแสดงผู้ตอบ/เวลาอนุมัติล่าสุดถูกต้อง รวมไม่มีคำตอบ มีร่างใหม่หลังฉบับอนุมัติ และข้อมูลถูกปกปิด
- [ ] ย้อนกลับรักษาตัวกรองเมื่อมีที่มา และ fallback ปลอดภัยจาก direct link/notification โดยไม่เปิดทาง external redirect
- [ ] Popover ผ่าน hover/focus/tap/Escape/outside click และ accessibility snapshot บน desktop/mobile
- [ ] Regression tests ด้าน authorization/revisions/redaction/attachments ผ่าน พร้อม authenticated synthetic browser checks และ cleanup
- [ ] อัปเดต HANDOFF และ GitHub Issue ด้วยหลักฐาน/ข้อจำกัดก่อนปิดงาน

## นอกขอบเขต

ไม่เปลี่ยนสิทธิ์หรือ clinical workflow, ไม่เพิ่ม restore/soft-hide, ไม่ลบ audit, ไม่เผยแพร่เคสเป็นบทความ และไม่เปลี่ยนระบบแจ้งเตือน

## ตรวจสอบรอบออกแบบ

ตรวจโค้ด case show/index และ RedactionManager เทียบกับ SPEC/doc/CONTEXT แล้ว ไม่มี runtime/database/account changes ในรอบนี้; ยังไม่มี implementation verification
