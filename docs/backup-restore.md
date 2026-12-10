# T11 — Backup and restore runbook

คำสั่งนี้ออกแบบให้สำรองข้อมูลสมมติ/ข้อมูลระบบไปยังปลายทางที่ผู้ดูแลจัดเตรียมแยกจาก `storage/app` และกู้คืนเข้า environment ใหม่เท่านั้น ไม่ทำลายฐานข้อมูลหรือเคสเดิมโดยอัตโนมัติ

## ตั้งค่าโดยไม่เก็บ secret ใน Git

กำหนดชื่อ path และค่าการเชื่อมต่อใน environment ของเครื่องที่จะรันงาน โดยไม่ใส่ key หรือ password ใน source, `.env.example`, เอกสาร หรือ log

- `DIS_BACKUP_ROOT` — ปลายทางสำรองที่ตั้งค่าแยกจาก application storage
- `DIS_BACKUP_KEY_FILE` — ไฟล์ raw key 32 bytes ที่ผู้ถือกุญแจดูแลแยกจาก repository
- `DIS_REDACTION_SOURCE` — path ของ redaction ledger ที่อยู่นอก backup bundle
- `DIS_RESTORE_DB_*` — PostgreSQL database ว่างของ environment สำหรับ restore โดยเฉพาะ

ตัวอย่างการสร้างไฟล์ key บนเครื่องดูแลกุญแจ (ไม่ commit ไฟล์นี้):

```text
php -r "file_put_contents('PATH_OUTSIDE_REPOSITORY', random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));"
```

กำหนด permission ของไฟล์ key และปลายทางให้ผู้รัน backup เท่านั้นอ่าน/เขียนได้ การตั้งค่า production ต้องใช้ secret manager หรือ mount แบบ read-only ตามนโยบายโรงพยาบาล

## Backup รายวัน

ก่อน backup ให้ export ledger จาก database เป็น source แยก แล้วจึงสร้าง bundle ที่ผูก checksum กับ ledger นั้น:

```text
php artisan dis:redactions:export PATH_TO_SEPARATE_REDACTION_SOURCE
php artisan dis:backup --redaction-source=PATH_TO_SEPARATE_REDACTION_SOURCE
```

`dis:backup` ใช้ `pg_dump` แบบ custom format, รวมไฟล์ใน `storage/app`, เข้ารหัสด้วย libsodium secretbox, เขียน bundle/receipt แบบ atomic และลบเฉพาะ bundle/receipt ที่เก่ากว่า retention 30 วันตามที่ตั้งค่าไว้ การสำเร็จต้องเกิดหลังทั้ง database, files, checksum, encryption และ retention สำเร็จ หากขั้นใดล้มเหลว command exit non-zero และ receipt ล่าสุดเป็น `failure`

ใน Laravel scheduler มีงาน export ledger และ backup รายวันตาม `DIS_BACKUP_AT` โดยหากไม่ได้ตั้งค่าปลายทางหรือ key งานจะล้มเหลวแบบ fail-closed

## Restore และ re-redaction

The restore ledger is deliberately allowed to be newer than the backup manifest. This supports restoring a historical bundle that predates a later redaction. The current external ledger is applied to the restored database, and restore remains blocked when a target is missing, a ledger entry is unsupported, or the final restored ledger is not an exact match. The manifest keeps the backup-time ledger checksum for audit history; it is not used to bypass current re-redaction.

เมื่อ ledger มีหลักฐาน ConsultationCase field case_deleted ระบบจะ lock เคสที่กู้คืน ลบข้อความ คำตอบ อ้างอิง ไฟล์ แท็ก การแจ้งเตือน การมอบหมาย และประเภทคำถามทั้งหมด คงเฉพาะ tombstone status=deleted, ปกปิดหัวเรื่อง/คำถาม/บริบท, scrub หัวเรื่องทุกแถวในประวัติ และสร้างแถว ลบคำถาม แบบไม่สร้าง revision ปลอม ไฟล์แนบของเคสต้องเป็น local disk และต้องมีอยู่ใน storage manifest ก่อนลบจาก target; หลักฐาน actor, history table, deletion-evidence table หรือ manifest ที่ยืนยันไม่ได้จะทำให้ restore ถูก block

ต้องเตรียม PostgreSQL database ใหม่ที่ว่างและ target root ใหม่ก่อนเสมอ ห้ามชี้ไป database ปัจจุบันหรือ directory ของแอปปัจจุบัน:

```text
php artisan dis:restore PATH_TO_ENCRYPTED_BUNDLE --target-root=PATH_TO_NEW_ENVIRONMENT --redaction-source=PATH_TO_SEPARATE_REDACTION_SOURCE
```

คำสั่งจะตรวจ checksum ของ bundle/ไฟล์และ checksum ของ redaction source, ตรวจ target database ว่าว่าง, แปลง dump ด้วย `pg_restore` แล้ว execute ด้วย `psql --set=ON_ERROR_STOP=1 --single-transaction` โดยไม่ใช้ `--clean`, คัดลอก storage, แล้ว re-apply ledger ลงฐานข้อมูลปลายทาง หาก ledger ขาด/เกิน/ไม่ตรง target หรือขั้น re-redaction ใดล้มเหลว transaction จะ rollback และ target จะมี `restore-status.json` เป็น `blocked` กับ marker `RESTORE_BLOCKED`

ระบบแยกต้องเปิดให้ผู้ใช้เข้าได้ต่อเมื่อ `restore-status.json` มี `status: ready` และ `open_for_users: true` เท่านั้น การมีไฟล์ข้อมูลหรือ database หลัง restore ไม่ถือว่าเปิดใช้งานแล้ว

### News deletion redaction

News deletion uses the external redaction ledger record `News::news_deleted` as the source of truth. Restore locks the matching news item, removes every restored revision and attachment, preserves the title-bearing `deleted` history event, records `news_deletion_files`, and removes the restored private files before marking the target ready. Missing news history/deletion-evidence tables, an unknown deleting actor, or a storage manifest that cannot prove every attachment path keeps the target blocked.

## การทดสอบบนเครื่องพัฒนา

ใช้ปลายทางจำลองแยกบนเครื่องพัฒนาและข้อมูลสังเคราะห์เท่านั้น ห้ามใช้ server จริงหรือข้อมูลผู้ป่วยจริง ตรวจอย่างน้อย:

1. backup สำเร็จมี encrypted bundle และ success receipt
2. เปลี่ยน/ลบ redaction source แล้ว restore ถูก block
3. restore source ถูกต้องลง database ใหม่ แล้วตรวจ `ready` และทดสอบว่าเนื้อหา/ไฟล์ที่ถูกปกปิดเข้าผ่าน application authorization ไม่ได้
4. ทำซ้ำหลัง restart และตรวจว่า named volumes เดิมของระบบหลักไม่ถูกเปลี่ยน

RPO ที่ออกแบบไว้คือ backup รายวัน จึงยอมรับข้อมูลล่าสุดหายได้ไม่เกิน 24 ชั่วโมงเมื่อ scheduler และปลายทางทำงานตามปกติ
