<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        @yield('title', 'Dashboard') | {{ $systemName }}
    </title>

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

    <div class="app-shell">
        <aside class="app-sidebar" id="app-sidebar">
            <div class="app-sidebar-brand">
                <div class="d-flex align-items-center gap-3">
                    <div class="fs-2">
                        <i class="bi bi-broadcast-pin"></i>
                    </div>

                    <div>
                        <div class="fw-bold fs-5">{{ $systemName }}</div>
                        <div class="small opacity-75">{{ $systemSubtitle }}</div>
                    </div>
                </div>
            </div>

            <nav class="py-3" aria-label="เมนูหลัก">
                <a
                    class="nav-link
                        {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                    href="{{ route('dashboard') }}"
                >
                    <i class="bi bi-grid"></i>
                    <span>ภาพรวมระบบ</span>
                </a>

                @if (auth()->user()->canOperateCommandCenter())
                    <a
                        class="nav-link
                            {{ request()->routeIs('admin.control-center', 'admin.live-control.*') ? 'active' : '' }}"
                        href="{{ route('admin.control-center') }}"
                    >
                        <i class="bi bi-display"></i>
                        <span>ศูนย์ควบคุมสด</span>
                    </a>

                    <a
                        class="nav-link
                            {{ request()->routeIs('admin.exam-sessions.*') ? 'active' : '' }}"
                        href="{{ route('admin.exam-sessions.index') }}"
                    >
                        <i class="bi bi-calendar-event"></i>
                        <span>จัดการรอบสอบ</span>
                    </a>

                    <a
                        class="nav-link
                            {{ request()->routeIs('admin.auto-playlists.*') ? 'active' : '' }}"
                        href="{{ route('admin.auto-playlists.index') }}"
                    >
                        <i class="bi bi-collection-play"></i>
                        <span>Auto Playlist</span>
                    </a>

                    <a
                        class="nav-link
                            {{ request()->routeIs('admin.announcements.*', 'admin.text-announcements.*', 'admin.image-announcements.*') ? 'active' : '' }}"
                        href="{{ route('admin.announcements.index') }}"
                    >
                        <i class="bi bi-megaphone"></i>
                        <span>ประกาศ</span>
                    </a>

                    <a
                        class="nav-link
                            {{ request()->routeIs('admin.voice-broadcasts.*') ? 'active' : '' }}"
                        href="{{ route('admin.voice-broadcasts.index') }}"
                    >
                        <i class="bi bi-volume-up"></i>
                        <span>เสียงประกาศ</span>
                    </a>

                    <a
                        class="nav-link
                            {{ request()->routeIs('admin.contact-channels.*') ? 'active' : '' }}"
                        href="{{ route('admin.contact-channels.index') }}"
                    >
                        <i class="bi bi-telephone"></i>
                        <span>ช่องทางติดต่อ</span>
                    </a>

                    <a
                        class="nav-link
                            {{ request()->routeIs('admin.problem-reports.*') ? 'active' : '' }}"
                        href="{{ route('admin.problem-reports.index') }}"
                    >
                        <i class="bi bi-exclamation-diamond"></i>
                        <span>ปัญหาและเหตุการณ์</span>
                    </a>
                @endif

                @if (auth()->user()->canAnswerQuestions())
                    <a
                        class="nav-link
                            {{ request()->routeIs('admin.exam-questions.*') ? 'active' : '' }}"
                        href="{{ route('admin.exam-questions.index') }}"
                    >
                        <i class="bi bi-chat-square-text"></i>
                        <span>คำถามกรรมการคุมสอบ</span>
                    </a>
                @endif

                @if (auth()->user()->hasRole('system_admin'))
                    <a
                        class="nav-link
                            {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"
                        href="{{ route('admin.users.index') }}"
                    >
                        <i class="bi bi-people"></i>
                        <span>ผู้ใช้งานและสิทธิ์</span>
                    </a>

                    <a
                        class="nav-link
                            {{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}"
                        href="{{ route('admin.activity-logs.index') }}"
                    >
                        <i class="bi bi-journal-text"></i>
                        <span>ประวัติการใช้งาน</span>
                    </a>

                    <a
                        class="nav-link
                            {{ request()->routeIs('system.settings', 'system.settings.*') ? 'active' : '' }}"
                        href="{{ route('system.settings') }}"
                    >
                        <i class="bi bi-gear"></i>
                        <span>ตั้งค่าระบบ</span>
                    </a>
                @endif
            </nav>
        </aside>

        <div class="app-main">
            <header class="app-topbar">
                <div
                    class="container-fluid h-100 d-flex
                        align-items-center justify-content-between px-4"
                >
                    <div class="d-flex align-items-center gap-3">
                        <button
                            type="button"
                            class="btn btn-outline-secondary d-lg-none"
                            id="sidebar-toggle"
                            aria-label="เปิดหรือปิดเมนู"
                        >
                            <i class="bi bi-list"></i>
                        </button>

                        <div>
                            <div class="fw-semibold">
                                @yield('page-title', 'ภาพรวมระบบ')
                            </div>

                            <div class="small text-secondary">
                                <span
                                    class="status-dot status-dot-online me-1"
                                    aria-hidden="true"
                                ></span>
                                {{ $systemStatusLabel }}
                            </div>
                        </div>
                    </div>

                    <div class="dropdown">
                        <button
                            class="btn btn-light dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            <i class="bi bi-person-circle me-2"></i>
                            {{ auth()->user()->name }}
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <span class="dropdown-item-text">
                                    <strong>
                                        {{ auth()->user()->role->label() }}
                                    </strong>

                                    <br>

                                    <small class="text-secondary">
                                        {{ auth()->user()->username }}
                                    </small>
                                </span>
                            </li>

                            <li><hr class="dropdown-divider"></li>

                            <li>
                                <form
                                    method="POST"
                                    action="{{ route('logout') }}"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="dropdown-item text-danger"
                                    >
                                        <i
                                            class="bi bi-box-arrow-right me-2"
                                        ></i>
                                        ออกจากระบบ
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <main id="main-content" class="container-fluid p-4">
                @if (session('success'))
                    <div
                        class="alert alert-success alert-dismissible fade show"
                        role="status"
                    >
                        <i class="bi bi-check-circle me-2"></i>
                        {{ session('success') }}

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="ปิด"
                        ></button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggle = document.getElementById('sidebar-toggle');
            const sidebar = document.getElementById('app-sidebar');

            toggle?.addEventListener('click', () => {
                sidebar?.classList.toggle('show');
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
