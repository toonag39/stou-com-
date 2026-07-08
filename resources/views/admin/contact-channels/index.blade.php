@extends('layouts.app')

@section('title', 'ช่องทางติดต่อ')
@section('page-title', 'ช่องทางติดต่อ')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">ช่องทางติดต่อ</h1>
        <p class="text-secondary mb-0">
            จัดการข้อมูลติดต่อศูนย์ควบคุมสำหรับ scene ช่องทางติดต่อบนจอ Display
        </p>
    </div>
</div>

<div class="eccc-card p-4 mb-4">
    <form method="GET" action="{{ route('admin.contact-channels.index') }}">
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
    <div class="eccc-card p-4 mb-4">
        <h2 class="h5 fw-bold mb-3">เพิ่มช่องทางติดต่อ</h2>

        <form method="POST" action="{{ route('admin.contact-channels.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="exam_session_id" value="{{ $selectedExamSession->id }}">

            <div class="row g-3">
                <div class="col-md-3">
                    <label for="type" class="form-label fw-semibold">ประเภท</label>
                    <select class="form-select" id="type" name="type">
                        @foreach ($types as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="label" class="form-label fw-semibold">ป้ายกำกับ</label>
                    <input class="form-control" id="label" name="label" required>
                </div>
                <div class="col-md-4">
                    <label for="value" class="form-label fw-semibold">ข้อมูลติดต่อ</label>
                    <input class="form-control" id="value" name="value" required>
                </div>
                <div class="col-md-2">
                    <label for="display_order" class="form-label fw-semibold">ลำดับ</label>
                    <input class="form-control" id="display_order" name="display_order" type="number" min="0" value="0">
                </div>
                <div class="col-md-8">
                    <label for="qr_image" class="form-label fw-semibold">QR Image</label>
                    <input class="form-control" id="qr_image" name="qr_image" type="file" accept="image/png,image/jpeg,image/webp">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1" checked>
                        <label class="form-check-label" for="is_active">เปิดใช้งาน</label>
                    </div>
                </div>
            </div>

            <div class="d-grid d-md-flex justify-content-md-end mt-3">
                <button type="submit" class="btn btn-eccc-primary">บันทึกช่องทางติดต่อ</button>
            </div>
        </form>
    </div>

    <div class="eccc-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>ลำดับ</th>
                        <th>ประเภท</th>
                        <th>ช่องทาง</th>
                        <th>QR</th>
                        <th>สถานะ</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contactChannels as $contactChannel)
                        <tr>
                            <td>{{ $contactChannel->display_order }}</td>
                            <td><span class="badge text-bg-light">{{ $contactChannel->type }}</span></td>
                            <td>
                                <div class="fw-semibold">{{ $contactChannel->label }}</div>
                                <div class="text-secondary small">{{ $contactChannel->value }}</div>
                            </td>
                            <td>
                                @if ($contactChannel->qrImageUrl())
                                    <img
                                        src="{{ $contactChannel->qrImageUrl() }}"
                                        alt="{{ $contactChannel->label }}"
                                        style="width: 64px; height: 64px; object-fit: cover; border-radius: 6px;"
                                    >
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $contactChannel->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $contactChannel->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน' }}
                                </span>
                            </td>
                            <td style="min-width: 360px;">
                                <form
                                    method="POST"
                                    action="{{ route('admin.contact-channels.update', $contactChannel) }}"
                                    enctype="multipart/form-data"
                                    class="d-grid gap-2 mb-2"
                                >
                                    @csrf
                                    @method('PUT')

                                    <div class="row g-2">
                                        <div class="col-4">
                                            <select class="form-select form-select-sm" name="type" aria-label="ประเภท">
                                                @foreach ($types as $type)
                                                    <option value="{{ $type }}" @selected($contactChannel->type === $type)>
                                                        {{ $type }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-5">
                                            <input
                                                class="form-control form-control-sm"
                                                name="label"
                                                value="{{ $contactChannel->label }}"
                                                maxlength="200"
                                                aria-label="ป้ายกำกับ"
                                                required
                                            >
                                        </div>
                                        <div class="col-3">
                                            <input
                                                class="form-control form-control-sm"
                                                name="display_order"
                                                type="number"
                                                min="0"
                                                max="9999"
                                                value="{{ $contactChannel->display_order }}"
                                                aria-label="ลำดับ"
                                            >
                                        </div>
                                    </div>

                                    <input
                                        class="form-control form-control-sm"
                                        name="value"
                                        value="{{ $contactChannel->value }}"
                                        maxlength="500"
                                        aria-label="ข้อมูลติดต่อ"
                                        required
                                    >

                                    <input
                                        class="form-control form-control-sm"
                                        name="qr_image"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        aria-label="QR Image"
                                    >

                                    <input type="hidden" name="is_active" value="0">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            id="contact-active-{{ $contactChannel->id }}"
                                            name="is_active"
                                            type="checkbox"
                                            value="1"
                                            @checked($contactChannel->is_active)
                                        >
                                        <label class="form-check-label small" for="contact-active-{{ $contactChannel->id }}">
                                            เปิดใช้งาน
                                        </label>
                                    </div>

                                    <button type="submit" class="btn btn-sm btn-eccc-primary">
                                        บันทึกการแก้ไข
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.contact-channels.toggle', $contactChannel) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        {{ $contactChannel->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">ยังไม่มีช่องทางติดต่อ</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($contactChannels->hasPages())
            <div class="border-top px-4 py-3">
                {{ $contactChannels->links() }}
            </div>
        @endif
    </div>
@else
    <div class="eccc-card p-5 text-center text-secondary">
        ยังไม่มีรอบสอบสำหรับสร้างช่องทางติดต่อ
    </div>
@endif
@endsection
