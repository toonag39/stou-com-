<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $systemName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="home-portal">
    <main class="home-portal-main">
        <section class="home-portal-header">
            <div class="home-portal-brand">
                <i class="bi bi-broadcast-pin"></i>
                <span>{{ $systemName }}</span>
            </div>

            <h1>{{ $systemDescription }}</h1>
            <p>
                {{ $organizationName }}
            </p>
        </section>

        <section class="home-role-grid" aria-label="เมนูเข้าใช้งานระบบ">
            <a class="home-role-card" href="{{ route('login') }}">
                <i class="bi bi-shield-lock"></i>
                <span>แอดมิน</span>
                <small>จัดการผู้ใช้งาน สิทธิ์ และตั้งค่าระบบ</small>
            </a>

            <a class="home-role-card" href="{{ route('login') }}">
                <i class="bi bi-calendar-check"></i>
                <span>ผู้จัดการสอบ</span>
                <small>จัดการรอบสอบ ประกาศ Display และศูนย์ควบคุมสด</small>
            </a>

            <a class="home-role-card" href="{{ route('viewer.login') }}">
                <i class="bi bi-display"></i>
                <span>กรรมการคุมสอบ</span>
                <small>เข้าสู่ Viewer Portal สำหรับประจำสถานีสอบ</small>
            </a>

            <a class="home-role-card" href="{{ route('login') }}">
                <i class="bi bi-chat-square-text"></i>
                <span>กรรมการตอบคำถาม</span>
                <small>เข้าสู่ระบบสำหรับติดตามและตอบคำถามผู้เข้าสอบ</small>
            </a>

            <a class="home-role-card" href="{{ route('login') }}">
                <i class="bi bi-graph-up-arrow"></i>
                <span>ผู้บริหาร</span>
                <small>ดูภาพรวมการสอบ สถานีออนไลน์ และปัญหาล่าสุด</small>
            </a>
        </section>

        <footer class="home-portal-footer">
            @auth
                <a href="{{ route('dashboard') }}">ไปยัง Dashboard ของฉัน</a>
            @else
                <a href="{{ route('login') }}">เข้าสู่ระบบเจ้าหน้าที่</a>
            @endauth
            <a href="{{ route('display.presentation') }}" target="_blank" rel="noopener">เปิด Display</a>
        </footer>
    </main>
</body>
</html>
