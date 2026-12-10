# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- เภสัชกร DIS ใช้รับเคส ตรวจคำถาม จัดหมวดหมู่ เขียนคำตอบ และเผยแพร่บทความ/แหล่งอ้างอิงภายในทีม
- บุคลากรโรงพยาบาลผู้ถาม ใช้ส่งคำถาม ติดตามบทสนทนา และอ่านคำตอบที่อนุมัติแล้วในขอบเขตของตนเอง
- ผู้ดูแลระบบจัดการบัญชีและสิทธิ์ แต่ไม่ควรเห็นข้อมูลเคสส่วนตัวเพียงเพราะมีสิทธิ์ admin

## Product Purpose

Pharmacy DIS เป็นระบบ Drug Information Service ภายในโรงพยาบาลสำหรับรับปรึกษาคำถามยา จัดการคำตอบแบบมี revision และเผยแพร่คลังความรู้ที่ผ่านการตรวจสอบ เป้าหมายคือให้ทีม DIS ทำงานได้เร็ว อ่านข้อมูลได้ชัด และรักษาขอบเขตข้อมูลส่วนตัวได้จริง

## Positioning

ระบบแยกเคสปรึกษาส่วนตัวออกจากบทความความรู้ที่เผยแพร่ โดยใช้ PostgreSQL-backed authorization, revision visibility, redaction ledger และการตรวจสิทธิ์ฝั่ง server เป็นแกนของ workflow ไม่ใช่เพียง UI filter

## Operating Context

- Thai-first authenticated web application ใช้งานบน desktop และ narrow viewport ในสภาพแวดล้อมโรงพยาบาล
- หน้าที่อยู่ในขอบเขตนี้เป็น workflow แบบ Operate: `/cases/{id}` สำหรับตรวจและตอบเคส และ `/articles/create` สำหรับเขียนบทความใหม่
- ผู้ใช้ต้องสแกนหัวข้อ คำถาม/คำตอบ metadata, keyword tags, question types, references และสถานะการบันทึกได้ในเวลาอันสั้น

## Capabilities and Constraints

- Laravel 13, Livewire 4, Blade, PostgreSQL และ Docker Compose เป็น runtime หลักของ repository นี้
- ข้อมูลคำตอบ บทความ แท็ก ประเภทคำถาม และ references มี revision/visibility/redaction rules ที่ต้องคงเดิมระหว่าง redesign
- ต้องรักษา server-side authorization, stale-write protection, validation และ local dirty data/volumes; ห้ามใส่ credential ใน source หรือเอกสาร
- UI ต้องรองรับ keyboard focus, inline validation, responsive reflow และ feedback ของ async Livewire actions

## Brand Commitments

- ชื่อผลิตภัณฑ์คือ Pharmacy DIS และศัพท์โดเมนหลักเป็นภาษาไทยผสมศัพท์เภสัชกรรมภาษาอังกฤษตามที่ผู้ใช้คุ้นเคย
- งาน workflow นี้ใช้ทิศทาง Clinical calm: สุขุม โปร่ง อ่านง่าย และให้ state/feedback เด่นกว่าการตกแต่ง

## Evidence on Hand

- [SPEC.md](./SPEC.md), [CONTEXT.md](./CONTEXT.md), [doc.md](./doc.md) และ [HANDOFF.md](./HANDOFF.md) เป็น product/domain evidence ของ repository
- Existing feature tests ครอบคลุม role boundaries, revision visibility, tags, question types, references, redaction และ backup/restore

## Product Principles

1. ความเป็นส่วนตัวและการอนุญาตฝั่ง server มาก่อนความสะดวกของ UI
2. ผู้ใช้ต้องเห็นสถานะของข้อมูลและ revision ที่กำลังแก้อย่างชัดเจน
3. จัดกลุ่มข้อมูลตามงานจริง ไม่ทำให้ทุกส่วนดูเป็น card ที่มีน้ำหนักเท่ากัน
4. การบันทึกที่สำเร็จหรือไม่สำเร็จต้องมี feedback ที่อ่านได้และนำผู้ใช้ไปแก้ได้ทันที

## Accessibility & Inclusion

- ใช้ semantic labels, keyboard-accessible controls, visible focus และ live-region feedback
- ข้อความไทยต้องอ่านได้ที่ narrow viewport โดยไม่พึ่งสีเพียงอย่างเดียว และต้องไม่ทำให้ focus หลุดหลัง Livewire update
