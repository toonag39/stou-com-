<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        @yield('title', 'เข้าสู่ระบบ') | {{ $systemName }}
    </title>

    <meta
        name="description"
        content="{{ $systemDescription }} {{ $organizationName }}"
    >

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <a href="#main-content" class="skip-link">
        ข้ามไปยังเนื้อหาหลัก
    </a>

    <main id="main-content">
        @yield('content')
    </main>
</body>
</html>
