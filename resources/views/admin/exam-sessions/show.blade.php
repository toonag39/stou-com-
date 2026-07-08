@extends('layouts.app')

@section('title', 'รายละเอียดรอบสอบ')
@section('page-title', 'รายละเอียดรอบสอบ')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">{{ $examSession->display_title }}</h1>
        <p class="text-secondary mb-0">
            รายละเอียดรอบสอบและเวลาที่ใช้เป็นข้อมูลอ้างอิงของระบบ
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.exam-sessions.index') }}" class="btn btn-outline-secondary">
            กลับ
        </a>

        @if ($examSession->status !== \App\Enums\ExamSessionStatus::ENDED || auth()->user()->canForceDelete())
            <a
                href="{{ route('admin.exam-sessions.edit', $examSession) }}"
                class="btn btn-eccc-primary"
            >
                <i class="bi bi-pencil-square me-2"></i>
                แก้ไข
            </a>
        @endif

        <form method="POST" action="{{ route('admin.exam-sessions.copy', $examSession) }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary">
                <i class="bi bi-files me-2"></i>
                คัดลอก
            </button>
        </form>

        @if (auth()->user()->canForceDelete())
            <form method="POST" action="{{ route('admin.exam-sessions.destroy', $examSession) }}">
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="btn btn-outline-danger"
                    onclick="return confirm('ยืนยันการลบรอบสอบนี้?')"
                >
                    <i class="bi bi-trash me-2"></i>
                    ลบ
                </button>
            </form>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="eccc-card p-4 h-100">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <h2 class="h5 fw-bold mb-0">ข้อมูลรอบสอบ</h2>
                <span class="badge {{ $examSession->status->badgeClass() }}">
                    {{ $examSession->status->label() }}
                </span>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="text-secondary small">ปีการศึกษา</div>
                    <div class="fw-semibold">{{ $examSession->academic_year }}</div>
                </div>

                <div class="col-md-6">
                    <div class="text-secondary small">ภาคการศึกษา</div>
                    <div class="fw-semibold">{{ $examSession->semester }}</div>
                </div>

                <div class="col-md-6">
                    <div class="text-secondary small">ประเภทการสอบ</div>
                    <div class="fw-semibold">{{ $examSession->exam_type }}</div>
                </div>

                <div class="col-md-6">
                    <div class="text-secondary small">ชื่อรอบ</div>
                    <div class="fw-semibold">{{ $examSession->round_name }}</div>
                </div>

                <div class="col-12">
                    <div class="text-secondary small">ชื่อที่แสดงในระบบ</div>
                    <div class="fw-semibold">{{ $examSession->display_title }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="eccc-card p-4 h-100">
            <h2 class="h5 fw-bold mb-4">ประวัติการบันทึก</h2>

            <div class="mb-3">
                <div class="text-secondary small">สร้างโดย</div>
                <div class="fw-semibold">{{ $examSession->creator?->name ?? '-' }}</div>
                <div class="small text-secondary">
                    {{ $examSession->created_at->format('d/m/Y H:i') }}
                </div>
            </div>

            <div>
                <div class="text-secondary small">ปรับปรุงล่าสุดโดย</div>
                <div class="fw-semibold">{{ $examSession->updater?->name ?? '-' }}</div>
                <div class="small text-secondary">
                    {{ $examSession->updated_at->format('d/m/Y H:i') }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="eccc-card p-4 mt-4">
    <h2 class="h5 fw-bold mb-4">เวลาสอบ</h2>

    <div class="row g-3">
        <div class="col-md-3">
            <div class="text-secondary small">วันที่สอบ</div>
            <div class="fw-semibold">{{ $examSession->exam_date->format('d/m/Y') }}</div>
        </div>

        <div class="col-md-3">
            <div class="text-secondary small">เวลาเริ่มสอบ</div>
            <div class="fw-semibold">{{ $examSession->start_time->format('d/m/Y H:i') }}</div>
        </div>

        <div class="col-md-3">
            <div class="text-secondary small">เวลาสิ้นสุดสอบ</div>
            <div class="fw-semibold">{{ $examSession->end_time->format('d/m/Y H:i') }}</div>
        </div>

        <div class="col-md-3">
            <div class="text-secondary small">เวลาสิ้นสุดส่งข้อสอบ</div>
            <div class="fw-semibold">
                {{ $examSession->submission_end_time->format('d/m/Y H:i') }}
            </div>
        </div>
    </div>
</div>
@endsection
