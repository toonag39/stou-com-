<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Presentation Display | {{ $systemName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="presentation-body">
    <main
        id="presentation-display"
        class="presentation-display"
        data-feed-url="{{ route('api.display.current', array_filter(['exam_session_id' => $examSessionId])) }}"
        aria-live="polite"
    >
        <header class="presentation-header">
            <div>
                <div class="presentation-brand">{{ $systemName }}</div>
                <div id="presentation-title" class="presentation-title">
                    กำลังเชื่อมต่อข้อมูลรอบสอบ
                </div>
            </div>

            <div class="presentation-status">
                <span id="connection-indicator" class="connection-indicator"></span>
                <span id="connection-label">กำลังเชื่อมต่อ</span>
                <span id="server-time">--:--:--</span>
            </div>
        </header>

        <section id="presentation-scene" class="presentation-scene">
            <div class="presentation-empty">
                <div class="presentation-empty-icon">
                    <i class="bi bi-broadcast-pin"></i>
                </div>
                <h1>กำลังโหลดข้อมูล</h1>
                <p>ระบบกำลังรับข้อมูลจากศูนย์ควบคุม</p>
            </div>
        </section>

        <footer id="live-message-bar" class="presentation-live-bar is-hidden">
            <span id="live-message-level" class="presentation-live-level"></span>
            <span id="live-message-text"></span>
        </footer>
    </main>
</body>
</html>
