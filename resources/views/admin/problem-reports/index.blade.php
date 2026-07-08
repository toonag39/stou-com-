@extends('layouts.app')

@section('title', 'ปัญหาและเหตุการณ์')
@section('page-title', 'ปัญหาและเหตุการณ์')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">ปัญหาและเหตุการณ์</h1>
        <p class="text-secondary mb-0">
            ติดตามปัญหาที่ Viewer รายงานระหว่างการสอบ
        </p>
    </div>
</div>

<div class="eccc-card p-4 mb-4">
    <form method="GET" action="{{ route('admin.problem-reports.index') }}">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="status" class="form-label fw-semibold">สถานะ</label>
                <select class="form-select" id="status" name="status">
                    <option value="">ทุกสถานะ</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label for="urgency" class="form-label fw-semibold">ความเร่งด่วน</label>
                <select class="form-select" id="urgency" name="urgency">
                    <option value="">ทุกระดับ</option>
                    @foreach ($urgencies as $urgency)
                        <option value="{{ $urgency->value }}" @selected($filters['urgency'] === $urgency->value)>
                            {{ $urgency->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-outline-secondary">กรอง</button>
            </div>
        </div>
    </form>
</div>

<div class="eccc-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>ผู้รายงาน</th>
                    <th>ปัญหา</th>
                    <th>ความเร่งด่วน</th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($problemReports as $problemReport)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $problemReport->reporter_workstation }}</div>
                            <div class="small text-secondary">{{ $problemReport->examSession?->display_title }}</div>
                            <div class="small text-secondary">{{ $problemReport->received_at->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $problemReport->problem_type }}</div>
                            <div class="text-secondary">{{ $problemReport->description }}</div>
                            @if ($problemReport->resolution_note)
                                <div class="small text-success mt-1">
                                    วิธีแก้ไข: {{ $problemReport->resolution_note }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $problemReport->urgency->badgeClass() }}">
                                {{ $problemReport->urgency->label() }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $problemReport->status->badgeClass() }}">
                                {{ $problemReport->status->label() }}
                            </span>
                        </td>
                        <td style="min-width: 260px;">
                            <form method="POST" action="{{ route('admin.problem-reports.update', $problemReport) }}">
                                @csrf
                                @method('PATCH')
                                <div class="d-grid gap-2">
                                    <select class="form-select form-select-sm" name="status">
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status->value }}" @selected($problemReport->status === $status)>
                                                {{ $status->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input
                                        type="text"
                                        class="form-control form-control-sm"
                                        name="resolution_note"
                                        value="{{ $problemReport->resolution_note }}"
                                        placeholder="บันทึกการดำเนินการ"
                                    >
                                    <button type="submit" class="btn btn-sm btn-eccc-primary">
                                        บันทึกสถานะ
                                    </button>
                                </div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-5">
                            ยังไม่มีรายงานปัญหา
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($problemReports->hasPages())
        <div class="border-top px-4 py-3">
            {{ $problemReports->links() }}
        </div>
    @endif
</div>
@endsection
