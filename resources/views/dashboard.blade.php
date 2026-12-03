<!doctype html>
<html lang="th">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>พื้นที่ทำงาน DIS</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="dis-auth-body">
        <main class="dis-auth-frame">
            <section class="dis-auth-sheet">
                <div class="dis-brand-lockup"><span class="dis-brand-mark">DIS</span><span>Drug Information Service</span><form method="post" action="{{ route('logout') }}" style="margin-left:auto">@csrf<button class="dis-link-button" type="submit">ออกจากระบบ</button></form></div>
                <div class="dis-dashboard">
                    <p class="dis-eyebrow">พื้นที่ทำงานส่วนตัว</p>
                    <h1>สวัสดี, {{ auth()->user()->display_name }}</h1>
                    <p class="dis-lede">บัญชีของคุณพร้อมสำหรับการถามและติดตามคำตอบจากทีม DIS</p>
                    <div class="dis-dashboard-grid">
                        <article><span class="dis-card-kicker">สถานะบัญชี</span><strong>ใช้งานได้</strong><p>เข้าถึงผ่าน LAN / VPN ของโรงพยาบาล</p></article>
                        <article><span class="dis-card-kicker">บทความความรู้</span><strong>กำลังเตรียมพื้นที่</strong><p>เนื้อหาที่ทีมตรวจข้อมูลแล้วจะเผยแพร่ที่นี่</p></article>
                    </div>
                    @if (auth()->user()->hasRole('admin'))
                        <p class="dis-admin-link"><a href="{{ route('admin.users') }}">เปิดการจัดการบัญชีและสิทธิ์ →</a></p>
                    @endif
                </div>
            </section>
        </main>
    </body>
</html>
