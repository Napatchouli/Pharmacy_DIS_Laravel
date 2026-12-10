# Pharmacy DIS

ก่อนพัฒนาหรือทบทวนงาน อ่าน [SPEC.md](./SPEC.md) สำหรับข้อกำหนดและเกณฑ์ตรวจรับ และ [CONTEXT.md](./CONTEXT.md) สำหรับคำศัพท์ ใช้ [doc.md](./doc.md) เมื่อต้องย้อนดูข้อสรุปการออกแบบ

## Agent skills

### Issue tracker

ใช้ GitHub Issues ของ Napatchouli/Pharmacy_DIS_Laravel ผ่าน gh โดยระบุ repo ชัดเจน ดู [issue tracker](./docs/agents/issue-tracker.md)

### Triage labels

ใช้ชื่อมาตรฐานทั้งห้าบทบาท ดู [triage labels](./docs/agents/triage-labels.md)

### Domain docs

ใช้ single-context โดยมี glossary ที่รากโปรเจคและ ADR ใน docs/adr เมื่อมีการตัดสินใจที่ควรบันทึก ดู [domain docs](./docs/agents/domain.md)

### Completion rule

- เมื่อทำงานเสร็จทุกครั้ง ให้ update GitHub Issue ที่เกี่ยวข้องใน `Napatchouli/Pharmacy_DIS_Laravel` ก่อนตอบผู้ใช้
- ใน Issue ให้บันทึกขอบเขตที่ทำเสร็จ ผลการตรวจสอบ และความเสี่ยงหรือข้อจำกัดที่ยังเหลืออยู่
- ปิด Issue เมื่อเกณฑ์รับงานครบแล้วเท่านั้น หากยังไม่มี Issue ให้สร้างหรือผูก Issue ก่อนสรุปงาน
- หาก GitHub ใช้งานไม่ได้ ให้ระบุสถานะการ update ที่ค้างอยู่และห้ามสรุปว่างานเสร็จสมบูรณ์