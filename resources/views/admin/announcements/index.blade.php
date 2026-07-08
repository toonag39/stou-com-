@extends('layouts.app')

@section('title', 'ประกาศ')
@section('page-title', 'ประกาศ')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">ประกาศข้อความและภาพ</h1>
        <p class="text-secondary mb-0">
            จัดการประกาศข้อความและประกาศรูปภาพสำหรับจอแสดงผลระหว่างการสอบ
        </p>
    </div>
</div>

<div class="eccc-card p-4 mb-4">
    <form method="GET" action="{{ route('admin.announcements.index') }}">
        <div class="row g-3 align-items-end">
            <div class="col-md-10">
                <label for="exam_session_id" class="form-label fw-semibold">รอบสอบ</label>
                <select class="form-select" id="exam_session_id" name="exam_session_id">
                    @foreach ($examSessions as $examSession)
                        <option value="{{ $examSession->id }}" @selected($selectedExamSession?->id === $examSession->id)>
                            {{ $examSession->display_title }} - {{ $examSession->status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-secondary">เลือก</button>
            </div>
        </div>
    </form>
</div>

@if ($selectedExamSession)
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="eccc-card p-3 h-100">
                <div class="small text-secondary">ข้อความที่เปิดใช้งาน</div>
                <div class="h3 fw-bold mb-0">{{ $announcementSummary['active_text'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="eccc-card p-3 h-100">
                <div class="small text-secondary">ภาพที่เปิดใช้งาน</div>
                <div class="h3 fw-bold mb-0">{{ $announcementSummary['active_images'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="eccc-card p-3 h-100">
                <div class="small text-secondary">ข้อความในนับถอยหลังสอบ</div>
                <div class="h3 fw-bold mb-0">{{ $announcementSummary['exam_countdown'] ?? 0 }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="eccc-card p-3 h-100">
                <div class="small text-secondary">ข้อความในนับถอยหลังส่งข้อสอบ</div>
                <div class="h3 fw-bold mb-0">{{ $announcementSummary['submission_countdown'] ?? 0 }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-6">
            <div class="eccc-card p-4 h-100">
                <h2 class="h5 fw-bold mb-3">สร้างประกาศข้อความ</h2>

                <form method="POST" action="{{ route('admin.text-announcements.store') }}">
                    @csrf
                    <input type="hidden" name="exam_session_id" value="{{ $selectedExamSession->id }}">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="text-title">หัวข้อ</label>
                        <input class="form-control" id="text-title" name="title" value="{{ old('title') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="text-body">ข้อความ</label>
                        <textarea class="form-control" id="text-body" name="body" rows="5" required>{{ old('body') }}</textarea>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="text-level">ระดับ</label>
                            <select class="form-select" id="text-level" name="level">
                                @foreach ($levels as $level)
                                    <option value="{{ $level }}">{{ $level }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="text-font-size">ขนาดตัวอักษร</label>
                            <input class="form-control" id="text-font-size" name="font_size" type="number" min="24" max="120" value="56">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="text-align">จัดแนว</label>
                            <select class="form-select" id="text-align" name="text_align">
                                <option value="center">center</option>
                                <option value="left">left</option>
                                <option value="right">right</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="text-order">ลำดับ</label>
                            <input class="form-control" id="text-order" name="display_order" type="number" min="0" max="9999" value="{{ old('display_order', 0) }}">
                        </div>
                    </div>

                    <div class="row g-3 mt-0">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="text-starts-at">เริ่มแสดง</label>
                            <input class="form-control" id="text-starts-at" name="starts_at" type="datetime-local">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="text-ends-at">สิ้นสุด</label>
                            <input class="form-control" id="text-ends-at" name="ends_at" type="datetime-local">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 mt-3">
                        <div class="form-check">
                            <input class="form-check-input" id="text-pinned" name="is_pinned" type="checkbox" value="1">
                            <label class="form-check-label" for="text-pinned">ปักหมุด</label>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" id="text-exam-countdown" name="show_on_exam_countdown" type="checkbox" value="1" @checked(old('show_on_exam_countdown'))>
                            <label class="form-check-label" for="text-exam-countdown">นับถอยหลังการสอบ</label>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" id="text-submission-countdown" name="show_on_submission_countdown" type="checkbox" value="1" @checked(old('show_on_submission_countdown'))>
                            <label class="form-check-label" for="text-submission-countdown">นับถอยหลังส่งข้อสอบ</label>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" id="text-active" name="is_active" type="checkbox" value="1" checked>
                            <label class="form-check-label" for="text-active">เปิดใช้งาน</label>
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-eccc-primary">บันทึกประกาศข้อความ</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="eccc-card p-4 h-100">
                <h2 class="h5 fw-bold mb-3">สร้างประกาศรูปภาพ</h2>

                <form method="POST" action="{{ route('admin.image-announcements.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="exam_session_id" value="{{ $selectedExamSession->id }}">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="image-title">หัวข้อ</label>
                        <input class="form-control @error('title') is-invalid @enderror" id="image-title" name="title" value="{{ old('title') }}" required>
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="image-file">ไฟล์รูปภาพ</label>
                        <input class="form-control @error('image') is-invalid @enderror" id="image-file" name="image" type="file" accept="image/png,image/jpeg,image/webp" required>
                        @error('image')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">รองรับ JPG, PNG, WEBP ขนาดไม่เกิน 5 MB</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="display-mode">รูปแบบแสดงผล</label>
                            <select class="form-select @error('display_mode') is-invalid @enderror" id="display-mode" name="display_mode">
                                @foreach ($displayModes as $displayMode)
                                    <option value="{{ $displayMode }}" @selected(old('display_mode', 'fit') === $displayMode)>{{ $displayMode }}</option>
                                @endforeach
                            </select>
                            @error('display_mode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="image-order">ลำดับ</label>
                            <input class="form-control @error('display_order') is-invalid @enderror" id="image-order" name="display_order" type="number" min="0" value="{{ old('display_order', 0) }}">
                            @error('display_order')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mt-0">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="image-starts-at">เริ่มแสดง</label>
                            <input class="form-control @error('starts_at') is-invalid @enderror" id="image-starts-at" name="starts_at" type="datetime-local" value="{{ old('starts_at') }}">
                            @error('starts_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="image-ends-at">สิ้นสุด</label>
                            <input class="form-control @error('ends_at') is-invalid @enderror" id="image-ends-at" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}">
                            @error('ends_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 mt-3">
                        <div class="form-check">
                            <input class="form-check-input" id="image-pinned" name="is_pinned" type="checkbox" value="1">
                            <label class="form-check-label" for="image-pinned">ปักหมุด</label>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" id="image-active" name="is_active" type="checkbox" value="1" checked>
                            <label class="form-check-label" for="image-active">เปิดใช้งาน</label>
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-eccc-primary">บันทึกประกาศรูปภาพ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="eccc-card p-4 mb-4">
        <h2 class="h5 fw-bold mb-3">ประกาศข้อความ</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>หัวข้อ</th>
                        <th>ระดับ</th>
                        <th>ลำดับ/ขนาด</th>
                        <th>สถานะ</th>
                        <th>ช่วงเวลา</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($textAnnouncements as $announcement)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $announcement->title }}</div>
                                <div class="text-secondary small">{{ Str::limit($announcement->body, 140) }}</div>
                            </td>
                            <td><span class="badge text-bg-info">{{ $announcement->level }}</span></td>
                            <td style="min-width: 220px;">
                                <form method="POST" action="{{ route('admin.text-announcements.update', $announcement) }}" class="announcement-inline-edit">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="title" value="{{ $announcement->title }}">
                                    <input type="hidden" name="body" value="{{ $announcement->body }}">
                                    <input type="hidden" name="level" value="{{ $announcement->level }}">
                                    <input type="hidden" name="text_align" value="{{ $announcement->text_align }}">
                                    <input type="hidden" name="starts_at" value="{{ $announcement->starts_at?->format('Y-m-d\TH:i') }}">
                                    <input type="hidden" name="ends_at" value="{{ $announcement->ends_at?->format('Y-m-d\TH:i') }}">
                                    @if ($announcement->is_pinned)
                                        <input type="hidden" name="is_pinned" value="1">
                                    @endif
                                    @if ($announcement->is_active)
                                        <input type="hidden" name="is_active" value="1">
                                    @endif

                                    <div class="row g-2">
                                        <div class="col-5">
                                            <label class="form-label small mb-1" for="text-order-{{ $announcement->id }}">ลำดับ</label>
                                            <input class="form-control form-control-sm" id="text-order-{{ $announcement->id }}" name="display_order" type="number" min="0" max="9999" value="{{ $announcement->display_order }}">
                                        </div>

                                        <div class="col-7">
                                            <label class="form-label small mb-1" for="text-font-size-{{ $announcement->id }}">ขนาด</label>
                                            <div class="input-group input-group-sm">
                                                <button class="btn btn-outline-secondary" type="button" data-font-step="-2" data-target="text-font-size-{{ $announcement->id }}">-</button>
                                                <input class="form-control text-center" id="text-font-size-{{ $announcement->id }}" name="font_size" type="number" min="24" max="120" value="{{ $announcement->font_size }}">
                                                <button class="btn btn-outline-secondary" type="button" data-font-step="2" data-target="text-font-size-{{ $announcement->id }}">+</button>
                                            </div>
                                        </div>
                                    </div>

                                    <input type="hidden" name="show_on_exam_countdown" value="0">
                                    <input type="hidden" name="show_on_submission_countdown" value="0">
                                    <div class="form-check mt-2">
                                        <input
                                            class="form-check-input"
                                            id="text-exam-countdown-{{ $announcement->id }}"
                                            name="show_on_exam_countdown"
                                            type="checkbox"
                                            value="1"
                                            @checked($announcement->show_on_exam_countdown)
                                        >
                                        <label class="form-check-label small" for="text-exam-countdown-{{ $announcement->id }}">
                                            นับถอยหลังการสอบ
                                        </label>
                                    </div>
                                    <div class="form-check mt-1">
                                        <input
                                            class="form-check-input"
                                            id="text-submission-countdown-{{ $announcement->id }}"
                                            name="show_on_submission_countdown"
                                            type="checkbox"
                                            value="1"
                                            @checked($announcement->show_on_submission_countdown)
                                        >
                                        <label class="form-check-label small" for="text-submission-countdown-{{ $announcement->id }}">
                                            นับถอยหลังส่งข้อสอบ
                                        </label>
                                    </div>

                                    <button class="btn btn-sm btn-eccc-primary mt-2" type="submit">บันทึก</button>
                                </form>
                            </td>
                            <td>
                                <span class="badge {{ $announcement->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $announcement->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน' }}
                                </span>
                                @if ($announcement->is_pinned)
                                    <span class="badge text-bg-warning">ปักหมุด</span>
                                @endif
                                @if ($announcement->show_on_exam_countdown)
                                    <span class="badge text-bg-primary">นับถอยหลังการสอบ</span>
                                @endif
                                @if ($announcement->show_on_submission_countdown)
                                    <span class="badge text-bg-primary">นับถอยหลังส่งข้อสอบ</span>
                                @endif
                            </td>
                            <td class="small text-secondary">
                                {{ $announcement->starts_at?->format('d/m/Y H:i') ?? 'ทันที' }}
                                -
                                {{ $announcement->ends_at?->format('d/m/Y H:i') ?? 'ไม่กำหนด' }}
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('admin.text-announcements.copy', $announcement) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">คัดลอก</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.text-announcements.toggle', $announcement) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                                            {{ $announcement->is_active ? 'ปิด' : 'เปิด' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">ยังไม่มีประกาศข้อความ</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="eccc-card p-4">
        <h2 class="h5 fw-bold mb-3">ประกาศรูปภาพ</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>หัวข้อ</th>
                        <th>รูปภาพ</th>
                        <th>รูปแบบ</th>
                        <th>สถานะ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($imageAnnouncements as $announcement)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $announcement->title }}</div>
                                <div class="text-secondary small">
                                    {{ $announcement->starts_at?->format('d/m/Y H:i') ?? 'ทันที' }}
                                    -
                                    {{ $announcement->ends_at?->format('d/m/Y H:i') ?? 'ไม่กำหนด' }}
                                </div>
                            </td>
                            <td>
                                <img
                                    src="{{ $announcement->imageUrl() }}"
                                    alt="{{ $announcement->title }}"
                                    style="width: 96px; height: 54px; object-fit: cover; border-radius: 6px;"
                                >
                            </td>
                            <td><span class="badge text-bg-light">{{ $announcement->display_mode }}</span></td>
                            <td>
                                <span class="badge {{ $announcement->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $announcement->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน' }}
                                </span>
                                @if ($announcement->is_pinned)
                                    <span class="badge text-bg-warning">ปักหมุด</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('admin.image-announcements.copy', $announcement) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">คัดลอก</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.image-announcements.toggle', $announcement) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                                            {{ $announcement->is_active ? 'ปิด' : 'เปิด' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-4">ยังไม่มีประกาศรูปภาพ</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="eccc-card p-5 text-center text-secondary">
        ยังไม่มีรอบสอบสำหรับสร้างประกาศ
    </div>
@endif
@endsection
