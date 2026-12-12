# Pharmacy DIS

## ภาพตัวอย่างหน้าจอ

ภาพต่อไปนี้มาจากชุดภาพตัวอย่างใน [`App_view_example/`](App_view_example/) และแสดงหน้าจอหลักของระบบจริงในบริบทข้อมูลสาธิต

<table>
  <tr>
    <td><img src="App_view_example/App_view%20%281%29.png" alt="หน้าหลัก Pharmacy DIS" width="480"></td>
    <td><img src="App_view_example/App_view%20%286%29.png" alt="หน้าเคส Pharmacy DIS" width="480"></td>
  </tr>
  <tr>
    <td><img src="App_view_example/App_view%20%288%29.png" alt="หน้าประวัติ Pharmacy DIS" width="480"></td>
    <td><img src="App_view_example/App_view%20%2810%29.png" alt="Knowledge Graph Pharmacy DIS" width="480"></td>
  </tr>
</table>

ภาพทั้งหมดในชุดตัวอย่างใช้ข้อมูลจำลองและไม่มีการเชื่อมต่อฐานข้อมูลจริง

This project is available under the [Apache License 2.0](LICENSE).

## GitHub Pages demo

The repository includes a separate static demo under [`demo/`](demo/). It does not boot Laravel, connect to PostgreSQL, or modify the production application. The demo uses synthetic JSON, a client-only session, and read-only interactions so visitors can explore the same Pharmacy DIS information architecture without sending data anywhere.

**Live demo:** [napatchouli.github.io/Pharmacy_DIS_Laravel](https://napatchouli.github.io/Pharmacy_DIS_Laravel/)

### Local preview

```bash
cd demo
npm ci
npm run validate:data
npm run dev
```

The production build uses the repository path `/Pharmacy_DIS_Laravel/` by default. Build it with `npm run build` and preview it with `npm run preview`. GitHub Pages deployment is handled by [`.github/workflows/deploy-demo.yml`](.github/workflows/deploy-demo.yml).

The demo is not a security boundary or a replacement for the Laravel application. It contains no password, account record, attachment, patient identifier, or live database connection. Actions that would write data in the real app are intentionally disabled and labelled as read-only.

ระบบ **Drug Information Service (DIS)** สำหรับทีมเภสัชกรของโรงพยาบาล ใช้รับคำถามยา/เคส ให้เภสัชกรตอบและทบทวนคำตอบ จัดการบทความและข่าวประกาศ พร้อมประวัติการเปลี่ยนแปลง การแจ้งเตือน Knowledge Graph และ Dashboard สำหรับงานปฏิบัติการ

ระบบออกแบบสำหรับการใช้งานภายในโรงพยาบาลผ่าน LAN/VPN โดยให้ PostgreSQL เป็นแหล่งข้อมูลหลัก และตรวจสิทธิ์ที่ฝั่ง server ทุกครั้ง

## ความสามารถหลัก

- **บัญชีและสิทธิ์** — สมัครบัญชี requester, บัญชีเภสัชกร DIS (`dis`) และผู้ดูแลระบบ (`admin`) พร้อมการบังคับเปลี่ยนรหัสผ่านและการยกเลิก session เดิมเมื่อบัญชีถูกเปลี่ยนสถานะ
- **Consultation cases** — ส่งคำถาม ระบุความเร่งด่วน/ประเภทคำถาม แนบไฟล์ มอบหมายเคส สนทนา เขียนคำตอบหลาย revision และอนุมัติคำตอบที่ผู้ถามเห็นได้
- **Knowledge base** — บทความและข่าวประกาศแบบ draft/revision/approved/published พร้อมแหล่งอ้างอิง keyword tags และประวัติ
- **Knowledge Graph** — `/graph` แสดงความสัมพันธ์ระหว่าง tag, category, คำถามบทความ และคำถามเคสที่เผยแพร่/ผู้มีสิทธิ์เข้าถึงสามารถเปิดรายการต้นทางได้
- **Dashboard** — `/dashboard` สรุปจำนวนคำถาม ประเภทคำถาม เวลาเฉลี่ยในการตอบ และหมวดคำถาม โดยกรองปี/เดือนได้
- **History, notifications และ redaction** — ตรวจประวัติการทำงาน แจ้งเตือนตามเคส ปกปิดข้อมูลตาม ledger และรองรับ backup/restore แบบตรวจสอบได้

## ภาพรวมสถาปัตยกรรม

```mermaid
flowchart LR
    B[Browser / LAN or VPN]
    R[Laravel routes]
    L[Livewire components]
    A[Server-side auth + role/session checks]
    S[Application services]
    M[Eloquent models + migrations]
    P[(PostgreSQL 16)]
    F[(Storage volume)]
    V[Vite-built assets]

    B --> R --> L
    L --> A
    A --> S --> M --> P
    S --> F
    B --> V

    subgraph Roles
        Q[Requester]
        D[DIS pharmacist]
        AD[Admin]
    end
    Q -. authenticated session .-> A
    D -. authenticated session .-> A
    AD -. authenticated session .-> A
```

### ลำดับงานเคสและการเผยแพร่คำตอบ

```mermaid
sequenceDiagram
    actor Requester as ผู้ถาม
    participant App as Laravel/Livewire
    participant DB as PostgreSQL
    actor Pharmacist as เภสัชกร DIS

    Requester->>App: สร้างเคส + คำถาม + ไฟล์แนบ
    App->>DB: บันทึกเคส (requester scope)
    App->>DB: สร้าง notification ให้ทีม DIS
    Pharmacist->>App: เปิด/รับเคสและอ่านข้อมูลที่ได้รับอนุญาต
    Pharmacist->>App: บันทึกคำตอบ revision
    App->>DB: บันทึก revision + reference + audit
    Pharmacist->>App: อนุมัติคำตอบ
    App->>DB: ตั้ง approved revision และสถานะเคส
    App-->>Requester: แสดงเฉพาะคำตอบที่อนุมัติ
```

### โมเดลข้อมูลที่ใช้บ่อย

```mermaid
erDiagram
    USERS ||--o{ CONSULTATION_CASES : requests
    USERS ||--o{ CASE_MESSAGES : sends
    USERS ||--o{ CASE_ANSWER_REVISIONS : authors
    USERS ||--o{ ARTICLES : authors
    USERS ||--o{ ARTICLE_REVISIONS : authors
    CONSULTATION_CASES ||--o{ CASE_MESSAGES : contains
    CONSULTATION_CASES ||--o{ CASE_ANSWER_REVISIONS : versions
    CASE_ANSWER_REVISIONS ||--o{ CASE_ANSWER_REFERENCES : cites
    ARTICLES ||--o{ ARTICLE_REVISIONS : versions
    ARTICLE_REVISIONS ||--o{ ARTICLE_REFERENCES : cites
    KEYWORD_TAGS ||--o{ KEYWORD_TAGGABLES : labels
    ARTICLE_REVISIONS ||--o{ ARTICLE_QUESTION_TYPES : categorizes
    CONSULTATION_CASES ||--o{ CASE_QUESTION_TYPES : categorizes
    CONSULTATION_CASES ||--o{ CASE_NOTIFICATIONS : notifies
    USERS ||--o{ CASE_NOTIFICATIONS : receives
    ATTACHMENTS }o--|| USERS : uploaded_by

    USERS {
        bigint id PK
        string username
        json roles
        boolean is_active
        int session_version
    }
    CONSULTATION_CASES {
        bigint id PK
        bigint requester_id FK
        bigint assignee_id FK
        string status
        string priority
        text question
        int answer_version
    }
    CASE_ANSWER_REVISIONS {
        bigint id PK
        bigint consultation_case_id FK
        bigint author_id FK
        int version
        text body_markdown
        timestamp approved_at
    }
    ARTICLES {
        bigint id PK
        bigint author_id FK
        string status
        bigint published_revision_id FK
    }
    ARTICLE_REVISIONS {
        bigint id PK
        bigint article_id FK
        bigint author_id FK
        string title
        text body_markdown
        timestamp approved_at
    }
    KEYWORD_TAGS {
        bigint id PK
        string name
        string normalized_name
    }
    ATTACHMENTS {
        bigint id PK
        string attachable_type
        bigint attachable_id
        string path
        string sha256
        timestamp revoked_at
    }
```

## สิทธิ์และเส้นทางหลัก

ทุก route ใน workspace ต้องมีบัญชีที่ active และ session version ตรงกับฐานข้อมูล การมี role `admin` ไม่ได้ทำให้เข้าถึงข้อมูลเคสหรือหน้าเฉพาะเภสัชกรโดยอัตโนมัติ

| กลุ่มผู้ใช้ | ขอบเขตหลัก |
| --- | --- |
| requester | สร้างและติดตามเคสของตนเอง อ่านคำตอบที่อนุมัติ และอ่านเนื้อหาที่เผยแพร่ |
| DIS pharmacist (`dis`) | จัดคิว/รับเคส ตอบและอนุมัติคำตอบ จัดการบทความ/ข่าวตาม workflow ดู `/graph` และ `/dashboard` |
| admin (`admin`) | จัดการบัญชีผู้ใช้ที่ `/admin/users`; สิทธิ์อื่นต้องระบุ role เพิ่มตามนโยบาย |

| Route | ใช้สำหรับ |
| --- | --- |
| `/login`, `/register`, `/profile` | เข้าสู่ระบบ สมัคร และจัดการโปรไฟล์ |
| `/home` | หน้า workspace และเนื้อหาล่าสุด |
| `/cases`, `/cases/create`, `/cases/{id}` | รายการ สร้าง และดำเนินการเคส |
| `/articles`, `/articles/create`, `/articles/{id}` | บทความและ revision |
| `/news`, `/news/create`, `/news/{id}` | ข่าวประกาศและ revision |
| `/notifications`, `/history` | การแจ้งเตือนและประวัติ |
| `/graph` | Knowledge Graph สำหรับ DIS |
| `/dashboard` | Dashboard metrics สำหรับ DIS |
| `/admin/users` | จัดการผู้ใช้สำหรับ admin |

## ติดตั้งด้วย Docker Compose

### สิ่งที่ต้องมี

- Git
- Docker Desktop ที่เปิดใช้งาน Docker Compose (Windows แนะนำ WSL2)
- พอร์ต `8080` และ `55433` ว่างบนเครื่อง

### เริ่มระบบ

```bash
git clone https://github.com/Napatchouli/Pharmacy_DIS_Laravel.git
cd Pharmacy_DIS_Laravel
docker compose up --build -d
```

เมื่อ container `app` เริ่มทำงานจะรัน migration ให้โดยอัตโนมัติ จากนั้นสร้างผู้ดูแลระบบแบบให้ shell ถามรหัสผ่าน (รหัสผ่านจะไม่อยู่ใน shell history ของคำสั่ง):

```bash
docker compose exec app php artisan dis:install-admin --username=Admin
```

เปิด [http://localhost:8080](http://localhost:8080) แล้วเข้าสู่ระบบ บัญชีเริ่มต้นจะถูกบังคับให้เปลี่ยนรหัสผ่านครั้งแรก ผู้ใช้ทั่วไปสมัครเองได้จาก `/register` และเริ่มด้วย role requester

PostgreSQL เปิดให้เชื่อมต่อจาก host ที่ `localhost:55433` ส่วนแอปเชื่อมต่อฐานข้อมูลผ่าน service name `db` และ named volumes จะเก็บข้อมูลไว้หลัง rebuild image

### คำสั่งพัฒนาที่ใช้บ่อย

```bash
# ตรวจสอบสถานะ container
docker compose ps

# รัน test suite
docker compose exec -T app php artisan test

# ตรวจ Blade cache / compile view
docker compose exec -T app php artisan view:cache

# เมื่อแก้ source ให้ rebuild เพราะ compose ไม่ได้ bind mount source เข้า app image
docker compose build app
docker compose up -d app
```

การ rebuild image สร้าง `APP_KEY` ใหม่จาก `.env.example` ของ image และอาจทำให้ session ใน browser เดิมใช้ไม่ได้ ให้ login ใหม่หลัง rebuild หากจำเป็น

## Backup และ restore

งาน backup/restore ต้องใช้ปลายทางและ key ที่อยู่นอก repository และข้อมูลสังเคราะห์/ข้อมูลที่ได้รับอนุญาตเท่านั้น:

```bash
php artisan dis:redactions:export PATH_TO_SEPARATE_REDACTION_SOURCE
php artisan dis:backup --redaction-source=PATH_TO_SEPARATE_REDACTION_SOURCE
php artisan dis:restore PATH_TO_ENCRYPTED_BUNDLE \
  --target-root=PATH_TO_NEW_ENVIRONMENT \
  --redaction-source=PATH_TO_SEPARATE_REDACTION_SOURCE
```

อ่านขั้นตอนและเงื่อนไข fail-closed เพิ่มเติมที่ [docs/backup-restore.md](docs/backup-restore.md) ห้ามชี้ restore ไปยัง database หรือ storage ของระบบปัจจุบัน และห้าม commit key, password, `.env` หรือ backup bundle

## โครงสร้างสำหรับผู้พัฒนาต่อ

| ตำแหน่ง | หน้าที่ |
| --- | --- |
| `app/Livewire/` | หน้าและ workflow ที่ผู้ใช้โต้ตอบผ่าน Livewire |
| `app/Services/` | กฎธุรกิจ การอนุมัติ ประวัติ การแจ้งเตือน กราฟ และ metrics |
| `app/Models/` | Eloquent models และความสัมพันธ์กับ schema |
| `app/Http/Controllers/` | endpoint ที่ต้องควบคุมการดาวน์โหลด/แสดงไฟล์ |
| `database/migrations/` | schema และข้อจำกัดฐานข้อมูล |
| `resources/views/` | Blade layout และ view ของแต่ละ workflow |
| `resources/css/` | design tokens และ style ของ UI |
| `tests/Feature/` | authorization และ workflow ระดับ HTTP/Livewire |
| `docs/` | acceptance, ADR และ runbook ที่ต้องอ่านก่อนเปลี่ยนกฎโดเมน |

ก่อนเปลี่ยน workflow หรือสิทธิ์ ให้อ่าน [SPEC.md](SPEC.md), [CONTEXT.md](CONTEXT.md), [doc.md](doc.md) และ [AGENTS.md](AGENTS.md) ก่อนเสมอ ถ้ามีการตัดสินใจถาวรให้เพิ่ม ADR ใน [docs/adr/](docs/adr/)

## ตรวจรับก่อนส่งงาน

อย่างน้อยให้รัน:

```bash
docker compose exec -T app php artisan test
docker compose exec -T app php artisan view:cache
git diff --check
```

การตรวจ browser จริงควรใช้บัญชีสังเคราะห์และตรวจ authorization ของ requester, DIS และ admin แยกกัน โดยเฉพาะ `/cases/{id}`, `/graph`, `/dashboard`, attachments และข้อมูลที่ถูก redaction

## ข้อจำกัดและความปลอดภัย

- ระบบนี้เป็น workspace ภายในโรงพยาบาล ไม่ใช่ public internet deployment ที่ตั้งค่าเสร็จแล้ว
- ต้องกำหนด `APP_KEY`, database credentials, backup key และ path ของ production ผ่าน secret manager หรือ environment ที่อยู่นอก Git
- ห้ามใส่ข้อมูลผู้ป่วยจริงใน fixtures, test, log หรือ backup สำหรับการพัฒนา
- Dashboard เป็น operational summary ไม่ใช่ SLA หรือระบบรายงานทางกฎหมาย
- Knowledge Graph แสดง metadata/ความสัมพันธ์ที่อนุญาต ไม่ควรใช้เป็นช่องทาง bypass authorization ของเนื้อหาต้นฉบับ

## เอกสารอ้างอิง

- [SPEC.md](SPEC.md) — ข้อกำหนดและ acceptance criteria
- [CONTEXT.md](CONTEXT.md) — glossary และ single-context ของโดเมน
- [doc.md](doc.md) — ข้อสรุปความต้องการและ design เดิม
- [HANDOFF.md](HANDOFF.md) — สถานะการพัฒนาล่าสุดและข้อควรระวังในการต่อเนื่องงาน
- [docs/adr/](docs/adr/) — architecture decisions
- [docs/backup-restore.md](docs/backup-restore.md) — runbook backup/restore

## License

โค้ดอยู่ภายใต้ [MIT License](https://opensource.org/licenses/MIT) เว้นแต่มีเอกสารหรือ dependency ระบุเป็นอย่างอื่น
