@extends('layouts.app')

@section('title', 'จัดการรอบสอบ')
@section('page-title', 'จัดการรอบสอบ')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">จัดการรอบสอบ</h1>
        <p class="text-secondary mb-0">
            สร้างและควบคุมสถานะรอบสอบสำหรับศูนย์ควบคุมการสื่อสาร
        </p>
    </div>

    <a href="{{ route('admin.exam-sessions.create') }}" class="btn btn-eccc-primary">
        <i class="bi bi-calendar-plus me-2"></i>
        สร้างรอบสอบ
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="eccc-card p-4 mb-4">
    <form method="GET" action="{{ route('admin.exam-sessions.index') }}">
        <div class="row g-3 align-items-end">
            <div class="col-lg-7">
                <label for="search" class="form-label fw-semibold">ค้นหา</label>
                <input
                    type="search"
                    class="form-control"
                    id="search"
                    name="search"
                    value="{{ $filters['search'] }}"
                    placeholder="ชื่อรอบสอบ ปีการศึกษา ภาค หรือประเภทการสอบ"
                >
            </div>

            <div class="col-md-6 col-lg-3">
                <label for="status" class="form-label fw-semibold">สถานะ</label>
                <select class="form-select" id="status" name="status">
                    <option value="">ทุกสถานะ</option>
                    @foreach ($statuses as $status)
                        <option
                            value="{{ $status->value }}"
                            @selected($filters['status'] === $status->value)
                        >
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6 col-lg-2 d-grid">
                <button type="submit" class="btn btn-outline-secondary">
                    <i class="bi bi-search me-2"></i>
                    ค้นหา
                </button>
            </div>
        </div>
    </form>
</div>

<div class="eccc-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">รอบสอบ</th>
                    <th scope="col">เวลา</th>
                    <th scope="col">สถานะ</th>
                    <th scope="col">ปรับปรุงล่าสุด</th>
                    <th scope="col" class="text-end">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($examSessions as $examSession)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $examSession->display_title }}</div>
                            <div class="small text-secondary">
                                ปี {{ $examSession->academic_year }}
                                · {{ $examSession->semester }}
                                · {{ $examSession->exam_type }}
                                · {{ $examSession->round_name }}
                            </div>
                        </td>
                        <td>
                            <div>{{ $examSession->exam_date->format('d/m/Y') }}</div>
                            <div class="small text-secondary">
                                {{ $examSession->start_time->format('H:i') }}
                                - {{ $examSession->end_time->format('H:i') }}
                                · ส่งถึง {{ $examSession->submission_end_time->format('H:i') }}
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $examSession->status->badgeClass() }}">
                                {{ $examSession->status->label() }}
                            </span>
                        </td>
                        <td>
                            <div>{{ $examSession->updated_at->format('d/m/Y H:i') }}</div>
                            <div class="small text-secondary">
                                {{ $examSession->updater?->name ?? '-' }}
                            </div>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-2 justify-content-end">
                                <a
                                    href="{{ route('admin.exam-sessions.show', $examSession) }}"
                                    class="btn btn-sm btn-outline-primary"
                                >
                                    <i class="bi bi-eye me-1"></i>
                                    รายละเอียด
                                </a>

                                @if ($examSession->status !== \App\Enums\ExamSessionStatus::ENDED || auth()->user()->canForceDelete())
                                <a
                                    href="{{ route('admin.exam-sessions.edit', $examSession) }}"
                                    class="btn btn-sm btn-outline-secondary"
                                >
                                    <i class="bi bi-pencil-square me-1"></i>
                                    แก้ไข
                                </a>
                                @endif

                                <form method="POST" action="{{ route('admin.exam-sessions.copy', $examSession) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-files me-1"></i>
                                        คัดลอก
                                    </button>
                                </form>

                                @if ($examSession->status->canStart())
                                    <form method="POST" action="{{ route('admin.exam-sessions.start', $examSession) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-play-circle me-1"></i>
                                            เริ่ม
                                        </button>
                                    </form>
                                @endif

                                @if ($examSession->status->canPause())
                                    <form method="POST" action="{{ route('admin.exam-sessions.pause', $examSession) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-warning">
                                            <i class="bi bi-pause-circle me-1"></i>
                                            หยุด
                                        </button>
                                    </form>
                                @endif

                                @if ($examSession->status->canResume())
                                    <form method="POST" action="{{ route('admin.exam-sessions.resume', $examSession) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-arrow-clockwise me-1"></i>
                                            ดำเนินต่อ
                                        </button>
                                    </form>
                                @endif

                                @if ($examSession->status->canEnd())
                                    <form method="POST" action="{{ route('admin.exam-sessions.end', $examSession) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-stop-circle me-1"></i>
                                            สิ้นสุด
                                        </button>
                                    </form>
                                @endif

                                @if (auth()->user()->canForceDelete())
                                    <form method="POST" action="{{ route('admin.exam-sessions.destroy', $examSession) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('ยืนยันการลบรอบสอบนี้? ข้อมูลจะแสดงเป็นถูกลบและไม่อยู่ในรายการใช้งาน')"
                                        >
                                            <i class="bi bi-trash me-1"></i>
                                            ลบ
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-5">
                            ยังไม่มีรอบสอบในระบบ
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($examSessions->hasPages())
        <div class="border-top px-4 py-3">
            {{ $examSessions->links() }}
        </div>
    @endif
</div>
@endsection
