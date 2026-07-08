<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Viewer Portal | {{ $systemName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <main
        id="viewer-portal"
        class="viewer-portal"
        data-feed-url="{{ route('api.viewer.current') }}"
        data-viewer-token="{{ session('viewer_session_token') }}"
    >
        <header class="viewer-topbar">
            <div class="viewer-identity">
                <div class="viewer-kicker">{{ $systemName }} Viewer</div>
                <h1 class="viewer-title">{{ $viewerSession->workstation_name }}</h1>
                <p class="viewer-subtitle">{{ $viewerSession->examSession->display_title }}</p>
            </div>

            <div class="viewer-actions">
                <span id="viewer-connection" class="badge text-bg-warning">กำลังเชื่อมต่อ</span>
                <form method="POST" action="{{ route('viewer.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger">
                        ออกจากระบบ
                    </button>
                </form>
            </div>
        </header>

        @if (session('success'))
            <div class="alert alert-success mx-4 mt-4">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger mx-4 mt-4">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <section class="viewer-content">
            <section class="viewer-overview">
                <div class="viewer-status-panel">
                    <div class="viewer-status-tile">
                        <div class="viewer-tile-icon"><i class="bi bi-display"></i></div>
                        <div>
                            <div class="viewer-tile-label">สถานะสถานี</div>
                            <div id="viewer-status" class="viewer-status-text">
                                {{ $viewerSession->status->label() }}
                            </div>
                        </div>
                    </div>

                    <div class="viewer-status-tile">
                        <div class="viewer-tile-icon"><i class="bi bi-volume-up"></i></div>
                        <div>
                            <div class="viewer-tile-label">เสียงประกาศ</div>
                            <div id="viewer-audio" class="viewer-status-text">
                                {{ $viewerSession->audio_enabled ? 'พร้อมใช้งาน' : 'ยังไม่เปิดใช้งาน' }}
                            </div>
                        </div>
                    </div>

                    <div class="viewer-status-tile">
                        <div class="viewer-tile-icon"><i class="bi bi-clock"></i></div>
                        <div>
                            <div class="viewer-tile-label">เวลาระบบ</div>
                            <div id="viewer-server-time" class="viewer-status-text">--:--:--</div>
                        </div>
                    </div>
                </div>
            </section>

            @if (! $viewerSession->audio_enabled)
                <form method="POST" action="{{ route('viewer.enter-duty') }}" class="viewer-duty-card">
                    @csrf
                    <div>
                        <div class="viewer-section-eyebrow">การปฏิบัติงาน</div>
                        <h2 class="viewer-section-title">เข้าประจำสถานี</h2>
                    </div>
                    <button type="submit" class="btn btn-eccc-primary">
                        <i class="bi bi-volume-up me-2"></i>
                        เข้าประจำสถานี
                    </button>
                </form>
            @else
                <section class="viewer-duty-card">
                    <div>
                        <div class="viewer-section-eyebrow">เสียงประกาศ</div>
                        <h2 class="viewer-section-title">เสียงประกาศพร้อมใช้งาน</h2>
                        <div id="viewer-audio-unlock-status" class="small text-secondary mt-2">
                            รอการเปิดเสียงบน browser
                        </div>
                    </div>
                    <div class="viewer-duty-actions">
                        <button type="button" class="btn btn-eccc-primary" id="viewer-audio-unlock">
                            <i class="bi bi-volume-up me-2"></i>
                            เปิด/ทดสอบเสียงประกาศ
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="viewer-voice-replay">
                            <i class="bi bi-arrow-clockwise me-2"></i>
                            เล่นเสียงประกาศล่าสุด
                        </button>
                    </div>
                </section>
            @endif

            <div class="viewer-primary-grid">
                <section class="viewer-card viewer-exam-card">
                    <div class="viewer-section-header">
                        <div>
                            <div class="viewer-section-eyebrow">รอบสอบ</div>
                            <h2 class="viewer-section-title">ข้อมูลการสอบ</h2>
                        </div>
                        <i class="bi bi-journal-check"></i>
                    </div>
                    <div id="viewer-exam-info" class="viewer-info-list mt-3">
                        <div>กำลังโหลดข้อมูล...</div>
                    </div>
                </section>

                <section class="viewer-card viewer-time-card">
                    <div class="viewer-section-header">
                        <div>
                            <div class="viewer-section-eyebrow">เวลา</div>
                            <h2 class="viewer-section-title">เวลาคงเหลือ</h2>
                        </div>
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div class="viewer-countdown mt-3">
                        <div>
                            <span class="viewer-countdown-label">สอบ</span>
                            <strong id="viewer-exam-countdown">--:--:--</strong>
                        </div>
                        <div>
                            <span class="viewer-countdown-label">ส่งข้อสอบ</span>
                            <strong id="viewer-submission-countdown">--:--:--</strong>
                        </div>
                    </div>
                </section>
            </div>

            <section class="viewer-section-block">
                <div class="viewer-section-header">
                    <div>
                        <div class="viewer-section-eyebrow">ประกาศ</div>
                        <h2 class="viewer-section-title">ประกาศจากศูนย์ควบคุม</h2>
                    </div>
                    <i class="bi bi-megaphone"></i>
                </div>

                <section id="viewer-live-message" class="viewer-live-message is-hidden">
                    <span id="viewer-live-level"></span>
                    <strong id="viewer-live-text"></strong>
                </section>

                <section id="viewer-announcements" class="viewer-announcements is-hidden mt-3">
                    <div id="viewer-text-announcements" class="viewer-announcement-list"></div>
                    <div id="viewer-image-announcements" class="viewer-image-announcement-grid mt-3"></div>
                </section>
            </section>

            <section class="viewer-section-block">
                <div class="viewer-section-header">
                    <div>
                        <div class="viewer-section-eyebrow">ปฏิบัติการ</div>
                        <h2 class="viewer-section-title">งานของกรรมการคุมสอบ</h2>
                    </div>
                    <i class="bi bi-ui-checks-grid"></i>
                </div>

                <div class="viewer-operations-grid">
                    <section class="viewer-card viewer-operation-card">
                        <div class="viewer-section-header viewer-section-header-compact">
                            <div>
                                <div class="viewer-section-eyebrow">คำถาม</div>
                                <h3 class="viewer-card-title">ถามกรรมการตอบคำถาม</h3>
                            </div>
                            <i class="bi bi-chat-dots"></i>
                        </div>
                        <form method="POST" action="{{ route('viewer.questions.store') }}" class="viewer-form-grid mt-3">
                            @csrf
                            <div>
                                <label for="subject_code" class="form-label fw-semibold">รหัสชุดวิชา</label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="subject_code"
                                    name="subject_code"
                                    value="{{ old('subject_code') }}"
                                    maxlength="50"
                                    placeholder="เช่น 10131"
                                >
                            </div>
                            <div>
                                <label for="question_type" class="form-label fw-semibold">ประเภทคำถาม</label>
                                <select class="form-select" id="question_type" name="question_type" required>
                                    <option value="exam_content" @selected(old('question_type') === 'exam_content')>เนื้อหาข้อสอบ</option>
                                    <option value="exam_process" @selected(old('question_type') === 'exam_process')>ขั้นตอนการสอบ</option>
                                    <option value="student_request" @selected(old('question_type') === 'student_request')>คำร้องจากผู้เข้าสอบ</option>
                                    <option value="general" @selected(old('question_type', 'general') === 'general')>ทั่วไป</option>
                                </select>
                            </div>
                            <div class="viewer-form-span">
                                <label for="question_text" class="form-label fw-semibold">คำถาม</label>
                                <textarea
                                    class="form-control"
                                    id="question_text"
                                    name="question_text"
                                    rows="3"
                                    maxlength="2000"
                                    required
                                >{{ old('question_text') }}</textarea>
                            </div>
                            <div class="viewer-form-actions">
                                <button type="submit" class="btn btn-eccc-primary w-100">
                                    <i class="bi bi-send me-2"></i>
                                    ส่งคำถาม
                                </button>
                            </div>
                        </form>

                        @if ($recentQuestions->isNotEmpty())
                            <div class="viewer-question-history mt-4">
                                @foreach ($recentQuestions as $question)
                                    <article class="viewer-question-item">
                                        <div class="d-flex flex-wrap justify-content-between gap-2">
                                            <div class="fw-semibold">
                                                {{ $question->subject_code ?: 'ไม่ระบุรหัสชุดวิชา' }}
                                            </div>
                                            <span class="badge {{ $question->status->badgeClass() }}">
                                                {{ $question->status->label() }}
                                            </span>
                                        </div>
                                        <div class="text-secondary small">
                                            {{ $question->asked_at->format('d/m/Y H:i') }}
                                        </div>
                                        <div class="mt-2">{{ $question->question_text }}</div>
                                        @if ($question->answer_text)
                                            <div class="viewer-question-answer mt-2">
                                                <div class="fw-semibold">คำตอบ</div>
                                                <div>{{ $question->answer_text }}</div>
                                                <div class="small text-secondary mt-1">
                                                    {{ $question->answerer?->name }}
                                                    @if ($question->answered_at)
                                                        · {{ $question->answered_at->format('d/m/Y H:i') }}
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section class="viewer-card viewer-operation-card viewer-problem-card">
                        <div class="viewer-section-header viewer-section-header-compact">
                            <div>
                                <div class="viewer-section-eyebrow">ปัญหา</div>
                                <h3 class="viewer-card-title">แจ้งปัญหา</h3>
                            </div>
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <form method="POST" action="{{ route('viewer.problems.store') }}" class="viewer-form-grid mt-3">
                            @csrf
                            <div>
                                <label for="problem_type" class="form-label fw-semibold">ประเภทปัญหา</label>
                                <select class="form-select" id="problem_type" name="problem_type" required>
                                    <option value="technical">ปัญหาเทคนิค</option>
                                    <option value="audio">เสียงประกาศ</option>
                                    <option value="exam_info">ข้อมูลการสอบ</option>
                                    <option value="other">อื่น ๆ</option>
                                </select>
                            </div>
                            <div>
                                <label for="urgency" class="form-label fw-semibold">ความเร่งด่วน</label>
                                <select class="form-select" id="urgency" name="urgency" required>
                                    <option value="medium">ปานกลาง</option>
                                    <option value="high">สูง</option>
                                    <option value="critical">วิกฤต</option>
                                    <option value="low">ต่ำ</option>
                                </select>
                            </div>
                            <div class="viewer-form-span">
                                <label for="description" class="form-label fw-semibold">รายละเอียด</label>
                                <textarea
                                    class="form-control"
                                    id="description"
                                    name="description"
                                    rows="3"
                                    maxlength="1000"
                                    required
                                ></textarea>
                            </div>
                            <div class="viewer-form-actions">
                                <button type="submit" class="btn btn-outline-danger w-100">
                                    <i class="bi bi-send me-2"></i>
                                    ส่งรายงาน
                                </button>
                            </div>
                        </form>
                    </section>
                </div>
            </section>
        </section>
    </main>
</body>
</html>
