# Pharmacy DIS GitHub Pages JSON Demo — Design

สถานะ: รอผู้ใช้อนุมัติ design ก่อนเริ่ม implementation

คำตอบที่ยืนยันหลัง builder check: ใช้ `master` และหน้าจอ runtime ปัจจุบันเป็น visual source of truth, ใช้ demo session แบบ login จำลอง, คง semantics ของ graph/dashboard, แสดงข้อมูลเผยแพร่ใน list/detail และสร้าง synthetic dataset ใหม่ทั้งหมด

## Intent

สร้างเดโมแบบ static สำหรับ GitHub Pages ที่ใช้ข้อมูล JSON แทน PostgreSQL แต่ให้ผู้ชมรู้สึกว่าเป็น Pharmacy DIS ตัวเดียวกับโปรเจคจริง: ภาษาไทย, layout, navigation, visual tokens, responsive behavior และ interaction หลักต้องสอดคล้องกับ Laravel/Livewire runtime

เดโมนี้มีไว้สำหรับการรับชมและทดลองกด ไม่ใช่ระบบปฏิบัติงานจริง และไม่ควรมีข้อมูลส่วนบุคคลหรือ credential ใด ๆ

## Goals

- เปิดดูผ่าน GitHub Pages repository path: `/Pharmacy_DIS_Laravel/`
- ครอบคลุมหน้าหลักแบบ read-only: login demo entry, home, dashboard, graph, notifications, news/list/detail, articles/list/detail, cases/list/detail, history และ profile
- ใช้ JSON เป็น source เดียวของข้อมูลเดโม และมีข้อมูล synthetic ที่ตรวจชื่อ/credential ต้องห้ามก่อน build
- รองรับ navigation, search/filter, pagination, article/news/case detail, graph pan/zoom/highlight, carousel และ responsive reflow
- ให้ visual language สืบทอดจาก `resources/css/modern-ui.css`, layout ของ Blade และมาตรฐาน Clinical calm ของโปรเจคจริง
- build ได้โดยไม่ต้องมี PHP, Laravel หรือ PostgreSQL และไม่เรียก network ภายนอกตอน runtime

## Non-goals

- ไม่ทำ authentication, authorization, session, password reset หรือ server-side security จริง
- ไม่เขียน/แก้/ลบข้อมูล และไม่ส่ง form ไปยัง API
- ไม่จำลอง workflow ที่ต้องมี backend เช่น assignment, revision conflict, redaction หรือ file upload จริง
- ไม่เปลี่ยน behavior ของ Laravel production app และไม่ใช้ข้อมูล Cloud database เป็น runtime source

## Anti-goals

- ไม่สร้าง mockup คนละ design กับโปรเจคจริง
- ไม่ฝัง password hash, credential, local database dump หรือข้อมูลผู้ป่วยลง repository/JSON
- ไม่พึ่ง CDN, Google Fonts, external API หรือ URL ที่อาจทำให้ GitHub Pages แสดงผลไม่ครบ
- ไม่ใช้ client-side filter เป็นข้ออ้างด้าน authorization; ทุกหน้าจะติดป้ายชัดเจนว่าเป็น synthetic read-only demo

## Chosen approach

เลือก **Vite static SPA + JSON** ในโฟลเดอร์ `demo/` โดยใช้ native ES modules/HTML/CSS เป็นหลัก ไม่เพิ่ม framework ใหม่ที่ไม่อยู่ใน runtime เดิม

### Alternatives considered

1. **Static SPA + JSON (เลือก)**: interactive และ maintain ง่ายที่สุดสำหรับ GitHub Pages; สามารถ reuse CSS/token และควบคุม repository-base routing ได้
2. **Blade snapshot + JavaScript เล็กน้อย**: initial HTML ใกล้ runtime แต่ทุกการเปลี่ยนข้อมูล/route ต้อง export ใหม่ และ interaction/route fallback เปราะ
3. **Pages frontend เรียก Laravel Cloud API**: หน้าตาใกล้สุดแต่ยังพึ่ง database/endpoint จริง ขัดกับ requirement ที่ต้องการ JSON-only และเพิ่มความเสี่ยงเรื่อง auth/CORS/data exposure

## Visual and interaction contract

- ใช้ palette/token เดิม (`--modern-ground`, `--modern-surface`, `--modern-ink`, `--modern-muted`, `--modern-accent`, border/shadow) และ typography/font asset ที่มีใน repository
- คงลำดับ navigation ปัจจุบัน: หน้าหลัก, แจ้งเตือน, ข่าวประกาศ, เคส, บทความ, ประวัติ, Knowledge Graph, Dashboard, โปรไฟล์; รายการที่เป็นสิทธิ์เฉพาะให้แสดงเป็น demo navigation พร้อมคำอธิบาย ไม่แอบอ้าง authorization จริง
- ใช้ inline SVG icon set ที่ให้ stroke/ขนาดสอดคล้องกับ Heroicons ใน Blade โดยไม่โหลด icon CDN
- ใช้ semantic landmarks, visible focus, keyboard navigation, `aria-current`, live status และ reduced-motion behavior
- หน้า detail ใช้ข้อมูล JSON เดียวกับ list เพื่อให้การกดจาก card/row ไม่กลายเป็นหน้าหลอกแยกชุด
- ปุ่ม write/action ที่ไม่มี backend แสดง disabled/read-only state และข้อความ “เดโมนี้ไม่บันทึกข้อมูลจริง” แทนการทำงานเงียบ ๆ

## Data contract

แยกไฟล์ใน `demo/data/` ตาม resource เพื่อแก้ไขง่าย:

- `users.json` — ชื่อสมมติและบทบาทสำหรับ header/profile เท่านั้น; ไม่มี password
- `articles.json`, `article-revisions.json`
- `news.json`, `news-revisions.json`
- `cases.json`, `case-messages.json`
- `notifications.json`, `history.json`
- `graph.json` — node/edge ที่ผ่านการทำให้เป็นข้อมูลสาธิตแล้ว
- `dashboard.json` — aggregates และ time-series สำหรับ filter ปี/เดือน

ทุกรายการมี stable id, title/label, status, display date และ relation ids เท่าที่หน้า demo ต้องใช้ การ build จะ validate JSON schema เบื้องต้นและ scan forbidden personal names/password-like fields ก่อนสร้าง artifact

## Route and behavior map

Hash router รองรับทั้งการเปิดจาก local preview และ repository path:

| Route | Demo behavior |
|---|---|
| `#/login` | หน้า login ของจริงในโหมด demo; ปุ่ม “เข้าสู่เดโม” สร้าง local demo session เท่านั้น |
| `#/home` | greeting, shortcuts, latest article carousel, monthly news carousel |
| `#/dashboard` | KPI/charts จาก `dashboard.json`, filter ปี/เดือน, empty state |
| `#/graph` | interactive nodes/edges, filter/highlight, pan/zoom, click node ไป detail |
| `#/notifications` | notification list, unread state แบบ client-only |
| `#/news`, `#/news/:id` | search/filter, list, pagination, detail/references |
| `#/articles`, `#/articles/:id` | search/filter, list, pagination, detail/revisions summary |
| `#/cases`, `#/cases/:id` | case list/filter, detail, messages/answer summary; ไม่แสดงข้อมูลผู้ป่วยจริง |
| `#/history` | แยกตาราง audit/history พร้อม page-item pagination แบบ read-only |
| `#/profile` | profile summary และ security notice; controls ไม่บันทึกจริง |

### Demo session contract

- ผู้ชมเริ่มที่ `#/login` และกด “เข้าสู่เดโม” เพื่อสร้าง session ของ persona เดียวชื่อ `เภสัชกร DIS เดโม`
- session เก็บใน `sessionStorage` เพื่อให้ reload ใน tab เดิมยังดูต่อได้; ไม่มี password หรือ account record ใน JSON
- route อื่นที่เปิดโดยไม่มี session จะ redirect กลับ `#/login`; logout ล้าง session แล้วกลับ login
- session นี้เป็นเพียง presentation guard ไม่ใช่ authorization และจะแสดง notice ว่าเป็น synthetic read-only demo

## Repository and deployment

- `demo/package.json`, `demo/vite.config.js`, `demo/src/`, `demo/data/`, `demo/public/`
- import/reuse production CSS tokens only where safe; demo-specific rules อยู่ใน `demo/src/styles.css` เพื่อไม่กระทบ Laravel build
- Vite `base` ตั้งจาก environment โดย default เป็น `/Pharmacy_DIS_Laravel/`
- GitHub Actions workflow build เฉพาะ `demo/` แล้ว deploy `demo/dist` ด้วย GitHub Pages Actions
- workflow ตรวจ JSON, build, และทำ static smoke ก่อน deploy
- README เพิ่มส่วน Demo/Pages, local preview, JSON data boundary และข้อจำกัด read-only

## Verification and acceptance

- `npm ci` + `npm run build` ใน `demo/` ผ่านบน clean checkout
- JSON validation และ forbidden-content scan ผ่าน โดยไม่พบ password/hash/ชื่อส่วนบุคคลที่กำหนดให้ anonymize
- Playwright/browser smoke ที่ 1440px และ 390px: ทุก route โหลด, ไม่มี horizontal overflow, nav และ links ทำงาน, graph/carosuel/pagination/filter ทำงาน
- ตรวจ repository path และ reload deep link ของ hash route บน Pages
- รัน Impeccable detector กับ demo targets หนึ่งครั้งหลัง UI เสร็จ และแก้ mechanical findings ที่เกี่ยวข้อง
- อัปเดต GitHub Issue ที่ผูกกับงานด้วย scope, verification และ limitations ก่อนสรุป

## Decisions left to builder

- เลือกโครงสร้าง component ของ vanilla JS และชื่อไฟล์ย่อยให้เหมาะกับขนาด demo
- เลือก chart rendering แบบ SVG/CSS/Canvas โดยไม่เพิ่ม dependency หนัก
- เลือก dataset synthetic ที่เพียงพอให้ทุก state (normal, empty, long text, pagination) แสดงผลได้
- เลือกวิธีสร้าง/ตรวจ JSON schema ที่เหมาะกับ toolchain เดิม ตราบใดที่ไม่เพิ่ม credential หรือ network runtime

## Builder-check resolutions

- ใช้ `master` และ rendered Laravel screens ปัจจุบันเป็น source of truth ระดับ screen/interaction; ไม่ทำเพียง token parity อย่างเดียว
- graph/dashboard ใช้ semantics เดิมของ production (node relations, visibility-shaped synthetic data, Bangkok-time dashboard cohorts และ metric labels) โดยไม่มี backend authorization
- list/detail แสดงเฉพาะ records ที่อยู่ในสถานะเผยแพร่/อ่านได้; revision/history page ใช้ records สาธิตที่คัดเลือกแยกจาก published content
- synthetic dataset จะไม่ยก raw fixture หรือ account records มาใช้; scan ครอบคลุมชื่อเดิมที่ต้อง anonymize, ชื่อ/ฟิลด์ผู้ป่วย, password/hash/token และ credential-like patterns

## Risks and limitations

- GitHub Pages เป็น static host จึงไม่มี server-side authorization; ต้องแสดง banner/notice ว่าเป็น demo เสมอ
- ข้อมูล JSON อาจล้าสมัยเมื่อ Laravel เปลี่ยน schema; README จะระบุว่าเป็น curated snapshot ไม่ใช่ database sync
- attachments จะใช้ placeholder/local demo assets เท่านั้น ไม่ expose storage จริง
- repository path ต้องตรงกับชื่อ repository; หากเปลี่ยนชื่อ repo ต้องปรับ Vite base และ workflow

