# GitHub Pages JSON Demo Implementation Plan

ผลลัพธ์ที่ต้องการคือ static demo ของ Pharmacy DIS ที่เปิดบน GitHub Pages repository path และให้ผู้ชมทดลอง navigation/detail/filter/graph/dashboard ได้ โดยใช้ JSON synthetic แทน PostgreSQL และคง visual language ของ Laravel runtime

แผนนี้อ้างอิง [design](../specs/2026-12-12-github-pages-json-demo-design.md) ที่ผู้ใช้อนุมัติแล้ว

## 1. เตรียมงานและขอบเขตข้อมูล

- ตรวจ `git status`, branch และ runtime ก่อนเริ่ม; ห้าม reset/clean หรือแตะ named PostgreSQL volumes
- ผูกงานกับ GitHub Issue ใหม่หรือ issue ที่ผู้ใช้ระบุ โดยบันทึก scope ว่าเป็น static read-only demo
- กำหนด allowlist ของ fields สำหรับ users, articles/revisions, news/revisions, cases/messages, notifications, history, graph และ dashboard
- สร้าง synthetic JSON ใหม่จากข้อมูลจำลองที่ตรวจแล้ว โดยไม่ export account rows, password/hash/token, attachments จริง หรือ free-text ที่มีข้อมูลผู้ป่วย
- เพิ่ม validation/privacy scan ที่ fail เมื่อพบ forbidden names, patient-like identifiers หรือ credential/hash patterns

**เสร็จเมื่อ:** `demo/data/*.json` ตรวจ schema เบื้องต้นผ่าน, ไม่มีข้อมูลต้องห้าม และมี fixture เพียงพอสำหรับ list/detail/empty/pagination/filter states

## 2. สร้าง static demo toolchain

- เพิ่ม `demo/package.json` และ `demo/vite.config.js` สำหรับ Vite build โดยตั้ง `base` จาก environment; default คือ `/Pharmacy_DIS_Laravel/`
- เพิ่ม `demo/index.html`, `demo/src/main.js`, `demo/src/router.js`, `demo/src/store.js` และ `demo/src/data-loader.js`
- ใช้ native ES modules และ DOM rendering; ไม่เพิ่ม backend หรือ runtime network dependency
- เพิ่ม `demo/public/` สำหรับ local font/assets ที่จำเป็น และใช้ inline SVG icons ที่สอดคล้องกับ Heroicons

**เสร็จเมื่อ:** `npm ci` และ `npm run build` ใน `demo/` สร้าง artifact ได้บนเครื่องที่ไม่มี PHP/Laravel/PostgreSQL

## 3. สร้าง shared shell ให้ตรง Laravel

- เพิ่ม `demo/src/styles.css` โดย reuse production tokens จาก `resources/css/modern-ui.css` และจำกัด demo-specific rules ไว้ใน demo
- สร้าง app shell: brand lockup, sticky nav, active link, notification badge, profile/logout controls และ read-only demo banner
- คง Thai-first copy, spacing, surface/border/shadow/radius และ responsive breakpoints จาก runtime
- รองรับ focus-visible, keyboard activation, `aria-current`, live-region feedback และ `prefers-reduced-motion`
- implement session contract: `#/login` → “เข้าสู่เดโม”, `sessionStorage`, guard deep links, logout กลับ login

**เสร็จเมื่อ:** shell แสดงเหมือน runtime ที่ desktop/mobile, nav ครบตาม design และ reload/logout ให้ผลตามสัญญา session

## 4. สร้าง route surfaces แบบ read-only

ทำ page modules ใน `demo/src/pages/` โดยใช้ store/data เดียวกัน:

- `LoginPage`, `HomePage`, `DashboardPage`, `GraphPage`
- `NotificationsPage`, `NewsListPage`, `NewsDetailPage`
- `ArticlesListPage`, `ArticleDetailPage`
- `CasesListPage`, `CaseDetailPage`
- `HistoryPage`, `ProfilePage`, `NotFoundPage`

แต่ละหน้าใช้ URL hash routes ตาม design, รองรับ loading/empty/long-content states, และแสดง notice สำหรับ action ที่เขียนข้อมูลไม่ได้

**เสร็จเมื่อ:** ทุก route เปิดได้ผ่าน nav และ deep link, list/detail ใช้ข้อมูลเดียวกัน, ไม่มีปุ่มที่ทำให้ผู้ชมเข้าใจว่าจะเขียน database จริง

## 5. ทำ interaction สำคัญให้ใกล้ runtime

- Home: article/news carousel, dots, autoplay และ reduced motion
- News/Articles/Cases: search, status/category filters, pagination และ detail links
- History: ตารางแยกชุด, page-item pagination และ active state
- Graph: node/edge rendering, type/category filters, pan/zoom, highlight และ click redirect ไป article/case detail
- Dashboard: year/month filters, KPI cards, category/urgency/response-time charts จาก JSON
- Notifications/Profile: unread state และ read-only security/profile messaging ใน client session เท่านั้น

**เสร็จเมื่อ:** interaction เหล่านี้ทำงานด้วย keyboard/mouse/touch ที่จำเป็นและไม่เกิด horizontal overflow ที่ 1440/390px

## 6. เพิ่ม GitHub Pages delivery

- เพิ่ม `.github/workflows/deploy-demo.yml` ที่ติดตั้ง dependencies ใน `demo/`, validate JSON, build และ upload `demo/dist`
- ใช้ `actions/configure-pages`, `actions/upload-pages-artifact`, `actions/deploy-pages` ตาม repository Pages flow
- เพิ่ม fallback/README guidance สำหรับ hash routes และ repository base path
- เพิ่มส่วน Demo ใน `README.md`: URL, local preview, data boundary, read-only limitation และวิธีแก้ `base` เมื่อเปลี่ยนชื่อ repo

**เสร็จเมื่อ:** workflow build ผ่านใน GitHub Actions และ Pages artifact เปิดจาก `/Pharmacy_DIS_Laravel/` ได้โดยไม่เรียก external API

## 7. ตรวจสอบและส่งมอบ

- static checks: JSON validation, privacy scan, `npm run build`, `git diff --check`
- browser QA ผ่าน Playwright ที่ 1440px/390px สำหรับ login guard, nav, home carousel, graph, dashboard filters, list/detail, pagination และ not-found
- รัน Impeccable detector กับ changed demo targets หนึ่งครั้งหลัง UI เสร็จ; แก้ mechanical findings ที่เกี่ยวข้อง
- ตรวจ source map/artifact ว่าไม่มี credential หรือ local database dump
- อัปเดต GitHub Issue ด้วย scope, test evidence, URL/limitations; ปรับ [HANDOFF.md](../../HANDOFF.md) พร้อม continuation prompt

**เสร็จเมื่อ:** evidence ครบ, GitHub issue ถูกอัปเดต และ repository ไม่มีไฟล์ชั่วคราว/credential ที่ไม่ควร commit

## Dependency order

1. Data contract/privacy scan
2. Demo toolchain/router/store
3. Shared shell and responsive CSS
4. Page surfaces
5. Graph/dashboard and interaction polish
6. Pages workflow and README
7. Browser QA, detector, issue/handoff update

## Open implementation choices

- ใช้ SVG/CSS/Canvas สำหรับ charts ตามความเหมาะสม โดยไม่เพิ่ม dependency หนัก
- แบ่ง modules/data files ตามขนาดจริงหลังตรวจ snapshot; ไม่เปลี่ยน contract ที่ design ระบุ
- ใช้ placeholder/local assets สำหรับ attachment/cover ที่ไม่มีไฟล์จริง

