@extends('layouts.app')

@section('title', 'ศูนย์ควบคุม')
@section('page-title', 'ภาพรวมศูนย์ควบคุม')

@section('content')
<div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">
            ยินดีต้อนรับ {{ $user->name }}
        </h1>

        <p class="text-secondary mb-0">
            ติดตามรอบสอบ สถานีผู้คุมสอบ ประกาศ ปัญหา และช่องทางสื่อสารจากหน้ากลางเดียว
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.control-center') }}" class="btn btn-primary">
            <i class="bi bi-broadcast-pin me-1"></i>
            Live Control
        </a>
        <a href="{{ route('admin.exam-sessions.create') }}" class="btn btn-outline-primary">
            <i class="bi bi-calendar-plus me-1"></i>
            สร้างรอบสอบ
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-sm-6 col-xl-3">
        <div class="eccc-card dashboard-stat p-4 h-100">
            <div class="dashboard-stat-icon mb-3">
                <i class="bi bi-calendar-check"></i>
            </div>

            <div class="text-secondary">รอบสอบปัจจุบัน</div>
            <div class="h4 fw-bold mt-2 mb-1">
                {{ $currentExamSession?->status->label() ?? 'ยังไม่มีรอบสอบ' }}
            </div>
            <div class="small text-secondary">
                {{ $activeExamSessionsCount }} รอบกำลังดำเนินการ / {{ $totalExamSessionsCount }} รอบทั้งหมด
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="eccc-card dashboard-stat p-4 h-100">
            <div class="dashboard-stat-icon mb-3">
                <i class="bi bi-display"></i>
            </div>

            <div class="text-secondary">Viewer ออนไลน์</div>
            <div class="display-6 fw-bold mt-2 mb-1">{{ $onlineViewersCount }}</div>
            <div class="small text-secondary">นับจากรอบสอบปัจจุบัน</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="eccc-card dashboard-stat p-4 h-100">
            <div class="dashboard-stat-icon mb-3">
                <i class="bi bi-exclamation-diamond"></i>
            </div>

            <div class="text-secondary">ปัญหาที่ยังเปิดอยู่</div>
            <div class="display-6 fw-bold mt-2 mb-1">{{ $openProblemsCount }}</div>
            <div class="small text-secondary">{{ $criticalOpenProblemsCount }} รายการเป็นระดับวิกฤต</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="eccc-card dashboard-stat p-4 h-100">
            <div class="dashboard-stat-icon mb-3">
                <i class="bi bi-megaphone"></i>
            </div>

            <div class="text-secondary">สื่อสารที่เปิดใช้งาน</div>
            <div class="display-6 fw-bold mt-2 mb-1">
                {{ $activeTextAnnouncementsCount + $activeImageAnnouncementsCount + $publishedVoiceBroadcastsCount }}
            </div>
            <div class="small text-secondary">ข้อความ รูปภาพ และเสียงประกาศ</div>
        </div>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-xl-5">
        <div class="eccc-card p-4 h-100">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">รอบสอบปัจจุบัน</h2>
                    <p class="text-secondary mb-0">ข้อมูลที่ระบบกำลังใช้กับ Display และ Viewer</p>
                </div>

                <a href="{{ route('admin.exam-sessions.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-list-ul me-1"></i>
                    ทั้งหมด
                </a>
            </div>

            @if ($currentExamSession)
                <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                    <div>
                        <div class="fw-bold">{{ $currentExamSession->display_title }}</div>
                        <div class="text-secondary small">
                            {{ $currentExamSession->exam_date?->format('d/m/Y') }}
                            {{ $currentExamSession->start_time?->format('H:i') }}-{{ $currentExamSession->end_time?->format('H:i') }}
                        </div>
                    </div>

                    <span class="badge {{ $currentExamSession->status->badgeClass() }}">
                        {{ $currentExamSession->status->label() }}
                    </span>
                </div>

                <dl class="row mb-0 small">
                    <dt class="col-5 text-secondary fw-normal">ประเภทการสอบ</dt>
                    <dd class="col-7 mb-2">{{ $currentExamSession->exam_type }}</dd>

                    <dt class="col-5 text-secondary fw-normal">ภาคการศึกษา</dt>
                    <dd class="col-7 mb-2">{{ $currentExamSession->semester }}</dd>

                    <dt class="col-5 text-secondary fw-normal">ปีการศึกษา</dt>
                    <dd class="col-7 mb-2">{{ $currentExamSession->academic_year }}</dd>

                    <dt class="col-5 text-secondary fw-normal">รอบ</dt>
                    <dd class="col-7 mb-0">{{ $currentExamSession->round_name }}</dd>
                </dl>
            @else
                <p class="text-secondary mb-0">
                    ยังไม่มีรอบสอบที่กำลังดำเนินการหรือรอเริ่มสอบ
                </p>
            @endif
        </div>
    </div>

    <div class="col-xl-7">
        <div class="eccc-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">ทางลัดการทำงาน</h2>

            <div class="row g-3">
                <div class="col-md-6">
                    <a href="{{ route('admin.announcements.index') }}" class="btn btn-light border w-100 text-start py-3">
                        <i class="bi bi-card-text me-2"></i>
                        ประกาศข้อความ/รูปภาพ
                        <span class="badge text-bg-secondary float-end">
                            {{ $activeTextAnnouncementsCount + $activeImageAnnouncementsCount }}
                        </span>
                    </a>
                </div>

                <div class="col-md-6">
                    <a href="{{ route('admin.voice-broadcasts.index') }}" class="btn btn-light border w-100 text-start py-3">
                        <i class="bi bi-volume-up me-2"></i>
                        เสียงประกาศ
                        <span class="badge text-bg-secondary float-end">{{ $publishedVoiceBroadcastsCount }}</span>
                    </a>
                </div>

                <div class="col-md-6">
                    <a href="{{ route('admin.auto-playlists.index') }}" class="btn btn-light border w-100 text-start py-3">
                        <i class="bi bi-repeat me-2"></i>
                        Auto Playlist
                        <span class="badge text-bg-secondary float-end">{{ $activeAutoPlaylistsCount }}</span>
                    </a>
                </div>

                <div class="col-md-6">
                    <a href="{{ route('admin.contact-channels.index') }}" class="btn btn-light border w-100 text-start py-3">
                        <i class="bi bi-qr-code me-2"></i>
                        ช่องทางติดต่อ
                        <span class="badge text-bg-secondary float-end">{{ $activeContactChannelsCount }}</span>
                    </a>
                </div>

                <div class="col-md-6">
                    <a href="{{ route('admin.problem-reports.index') }}" class="btn btn-light border w-100 text-start py-3">
                        <i class="bi bi-tools me-2"></i>
                        จัดการปัญหา
                        <span class="badge text-bg-danger float-end">{{ $openProblemsCount }}</span>
                    </a>
                </div>

                @if ($user->role->canForceDelete())
                    <div class="col-md-6">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-light border w-100 text-start py-3">
                            <i class="bi bi-people me-2"></i>
                            ผู้ใช้งานระบบ
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-xl-6">
        <div class="eccc-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="h5 fw-bold mb-0">รอบสอบล่าสุด</h2>
                <span class="badge text-bg-light">{{ $draftExamSessionsCount }} แบบร่าง</span>
            </div>

            @if ($recentExamSessions->isEmpty())
                <p class="text-secondary mb-0">ยังไม่มีข้อมูลรอบสอบ</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">รอบสอบ</th>
                                <th scope="col">วันเวลา</th>
                                <th scope="col">สถานะ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentExamSessions as $examSession)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $examSession->display_title }}</div>
                                        <div class="text-secondary small">{{ $examSession->round_name }}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $examSession->exam_date?->format('d/m/Y') }}
                                        <div class="text-secondary small">
                                            {{ $examSession->start_time?->format('H:i') }}-{{ $examSession->end_time?->format('H:i') }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $examSession->status->badgeClass() }}">
                                            {{ $examSession->status->label() }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-xl-6">
        <div class="eccc-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 class="h5 fw-bold mb-0">ปัญหาล่าสุด</h2>
                <span class="badge text-bg-light">
                    ใหม่ {{ $problemStatusCounts['new'] }} / กำลังดำเนินการ {{ $problemStatusCounts['in_progress'] }}
                </span>
            </div>

            @if ($recentProblemReports->isEmpty())
                <p class="text-secondary mb-0">ยังไม่มีรายงานปัญหา</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">สถานี</th>
                                <th scope="col">รายละเอียด</th>
                                <th scope="col">สถานะ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentProblemReports as $problemReport)
                                <tr>
                                    <td class="text-nowrap">
                                        {{ $problemReport->reporter_workstation }}
                                        <div class="text-secondary small">
                                            {{ $problemReport->received_at?->format('d/m/Y H:i') }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $problemReport->problem_type }}</div>
                                        <div class="text-secondary small">{{ $problemReport->description }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $problemReport->urgency->badgeClass() }} mb-1">
                                            {{ $problemReport->urgency->label() }}
                                        </span>
                                        <span class="badge {{ $problemReport->status->badgeClass() }}">
                                            {{ $problemReport->status->label() }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="eccc-card p-4 mt-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
            <h2 class="h5 fw-bold mb-1">สถานะระบบ</h2>
            <p class="text-secondary mb-0">
                Laravel {{ app()->version() }} / Database {{ config('database.default') }} / {{ now()->format('d/m/Y H:i:s') }}
            </p>
        </div>

        @if ($user->role->canForceDelete())
            <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-clock-history me-1"></i>
                ประวัติการใช้งาน
            </a>
        @endif
    </div>
</div>
@endsection
