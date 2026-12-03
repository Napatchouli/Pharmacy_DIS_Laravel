# Issue tracker: GitHub

Issues และ specs อยู่ใน GitHub Issues ของ [Napatchouli/Pharmacy_DIS_Laravel](https://github.com/Napatchouli/Pharmacy_DIS_Laravel)

ใช้ gh CLI โดยระบุ `--repo Napatchouli/Pharmacy_DIS_Laravel` ทุกครั้ง โฟลเดอร์ทำงานยังไม่จำเป็นต้องมี Git remote จึงห้ามอาศัยการอนุมาน repo จาก working directory

## Operations

- Create: `gh issue create --repo Napatchouli/Pharmacy_DIS_Laravel --title "..." --body-file <file> --label ready-for-agent`
- Read: `gh issue view <number> --repo Napatchouli/Pharmacy_DIS_Laravel --comments`
- List: `gh issue list --repo Napatchouli/Pharmacy_DIS_Laravel --state open --json number,title,body,labels`
- Comment: `gh issue comment <number> --repo Napatchouli/Pharmacy_DIS_Laravel --body-file <file>`
- Labels: `gh issue edit <number> --repo Napatchouli/Pharmacy_DIS_Laravel --add-label <label>` หรือ `--remove-label <label>`
- Close: `gh issue close <number> --repo Napatchouli/Pharmacy_DIS_Laravel`

ข้อความหลายบรรทัดให้เขียนลงไฟล์ UTF-8 แล้วส่งผ่าน --body-file เพื่อรักษาเนื้อหาและหลีกเลี่ยงปัญหา shell quoting ตรวจ issue ที่มีอยู่ก่อนสร้างเพื่อลดการซ้ำ

เมื่อ skill ระบุ publish to the issue tracker ให้สร้าง GitHub issue เมื่อระบุ fetch the relevant ticket ให้อ่าน issue พร้อม comments และ labels

## Pull requests as a triage surface

**PRs as a request surface: no.**

PR ไม่เป็นคิว feature request ของ triage เปลี่ยนค่านี้ได้หากต้องการในภายหลัง
