<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Viewer Login | {{ $systemName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <main class="viewer-auth-page">
        <div class="viewer-auth-panel">
            <div class="auth-brand-mark mb-4" aria-hidden="true">
                <i class="bi bi-display"></i>
            </div>

            <h1 class="h2 fw-bold mb-2">Viewer Portal</h1>
            <p class="text-secondary mb-4">
                สำหรับสถานีปฏิบัติงานหรือกรรมการคุมสอบ
            </p>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('viewer.login.store') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="exam_session_id" class="form-label fw-semibold">รอบสอบ</label>
                    <select
                        class="form-select"
                        id="exam_session_id"
                        name="exam_session_id"
                        required
                    >
                        @forelse ($examSessions as $examSession)
                            <option value="{{ $examSession->id }}" @selected(old('exam_session_id') == $examSession->id)>
                                {{ $examSession->display_title }}
                            </option>
                        @empty
                            <option value="">ยังไม่มีรอบสอบที่เปิดใช้งาน</option>
                        @endforelse
                    </select>
                </div>

                <div class="mb-3">
                    <label for="workstation_name" class="form-label fw-semibold">
                        ชื่อสถานี / จุดปฏิบัติงาน
                    </label>
                    <input
                        type="text"
                        class="form-control"
                        id="workstation_name"
                        name="workstation_name"
                        value="{{ old('workstation_name') }}"
                        maxlength="150"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-4">
                    <label for="viewer_password" class="form-label fw-semibold">
                        รหัสผ่าน Viewer
                    </label>
                    <input
                        type="password"
                        class="form-control"
                        id="viewer_password"
                        name="viewer_password"
                        maxlength="255"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-eccc-primary w-100" @disabled($examSessions->isEmpty())>
                    <i class="bi bi-box-arrow-in-right me-2"></i>
                    เข้าสู่ Viewer Portal
                </button>
            </form>
        </div>
    </main>
</body>
</html>
