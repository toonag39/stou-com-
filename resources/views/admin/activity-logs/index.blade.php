@extends('layouts.app')

@section('title', 'ประวัติการใช้งาน')
@section('page-title', 'ประวัติการใช้งาน')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">ประวัติการใช้งาน</h1>
        <p class="text-secondary mb-0">
            ตรวจสอบกิจกรรมสำคัญของผู้ใช้และการเปลี่ยนแปลงข้อมูลในระบบ
        </p>
    </div>
</div>

<div class="eccc-card p-4 mb-4">
    <form method="GET" action="{{ route('admin.activity-logs.index') }}">
        <div class="row g-3 align-items-end">
            <div class="col-md-6 col-xl-3">
                <label for="exam_session_id" class="form-label fw-semibold">รอบสอบ</label>
                <select class="form-select" id="exam_session_id" name="exam_session_id">
                    <option value="">ทุกรอบสอบ</option>
                    @foreach ($examSessions as $examSession)
                        <option value="{{ $examSession->id }}" @selected($filters['exam_session_id'] === (string) $examSession->id)>
                            {{ $examSession->display_title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6 col-xl-2">
                <label for="module" class="form-label fw-semibold">Module</label>
                <select class="form-select" id="module" name="module">
                    <option value="">ทุก module</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module }}" @selected($filters['module'] === $module)>
                            {{ $module }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6 col-xl-2">
                <label for="action" class="form-label fw-semibold">Action</label>
                <select class="form-select" id="action" name="action">
                    <option value="">ทุก action</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected($filters['action'] === $action)>
                            {{ $action }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6 col-xl-3">
                <label for="user_id" class="form-label fw-semibold">ผู้ใช้</label>
                <select class="form-select" id="user_id" name="user_id">
                    <option value="">ทุกผู้ใช้</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected($filters['user_id'] === (string) $user->id)>
                            {{ $user->name }} ({{ $user->username }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-xl-2">
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-outline-secondary">
                        กรอง
                    </button>
                    <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-light border">
                        รีเซตการกรอง
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

@forelse ($groupedActivityLogs as $groupKey => $logs)
    @php
        $examSession = $logs->first()->examSession;
    @endphp

    <div class="eccc-card p-0 overflow-hidden mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom px-4 py-3">
            <div>
                <h2 class="h5 fw-bold mb-1">
                    {{ $examSession?->display_title ?? 'ไม่ผูกกับรอบสอบ' }}
                </h2>
                <div class="small text-secondary">
                    @if ($examSession)
                        {{ $examSession->exam_date?->format('d/m/Y') }}
                        {{ $examSession->start_time?->format('H:i') }}
                        · {{ $examSession->status?->label() }}
                    @else
                        กิจกรรมระดับระบบหรือข้อมูลเก่าที่ยังไม่มีรหัสรอบสอบ
                    @endif
                </div>
            </div>
            <span class="badge text-bg-light">{{ $logs->count() }} รายการในหน้านี้</span>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>เวลา</th>
                        <th>ผู้ใช้</th>
                        <th>กิจกรรม</th>
                        <th>เป้าหมาย</th>
                        <th>ข้อมูล</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $activityLog)
                        <tr>
                            <td class="text-nowrap">
                                {{ $activityLog->created_at?->format('d/m/Y H:i:s') }}
                                <div class="small text-secondary">{{ $activityLog->ip_address }}</div>
                            </td>

                            <td>
                                <div class="fw-semibold">
                                    {{ $activityLog->user?->name ?? 'System / Viewer' }}
                                </div>
                                <div class="small text-secondary">
                                    {{ $activityLog->role_context ?? '-' }}
                                </div>
                            </td>

                            <td>
                                <div class="fw-semibold">{{ $activityLog->action }}</div>
                                <span class="badge text-bg-light">{{ $activityLog->module }}</span>
                            </td>

                            <td>
                                @if ($activityLog->target_type)
                                    <div class="small">{{ class_basename($activityLog->target_type) }}</div>
                                    <div class="small text-secondary">#{{ $activityLog->target_id }}</div>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>

                            <td style="min-width: 360px;">
                                @if ($activityLog->old_values_json || $activityLog->new_values_json)
                                    <div class="accordion" id="activity-log-{{ $activityLog->id }}">
                                        @if ($activityLog->old_values_json)
                                            <div class="accordion-item">
                                                <h2 class="accordion-header">
                                                    <button
                                                        class="accordion-button collapsed py-2"
                                                        type="button"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#activity-log-old-{{ $activityLog->id }}"
                                                        aria-expanded="false"
                                                        aria-controls="activity-log-old-{{ $activityLog->id }}"
                                                    >
                                                        ก่อนแก้ไข
                                                    </button>
                                                </h2>
                                                <div
                                                    id="activity-log-old-{{ $activityLog->id }}"
                                                    class="accordion-collapse collapse"
                                                    data-bs-parent="#activity-log-{{ $activityLog->id }}"
                                                >
                                                    <pre class="small bg-light p-3 mb-0"><code>{{ json_encode($activityLog->old_values_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></pre>
                                                </div>
                                            </div>
                                        @endif

                                        @if ($activityLog->new_values_json)
                                            <div class="accordion-item">
                                                <h2 class="accordion-header">
                                                    <button
                                                        class="accordion-button collapsed py-2"
                                                        type="button"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#activity-log-new-{{ $activityLog->id }}"
                                                        aria-expanded="false"
                                                        aria-controls="activity-log-new-{{ $activityLog->id }}"
                                                    >
                                                        หลังแก้ไข
                                                    </button>
                                                </h2>
                                                <div
                                                    id="activity-log-new-{{ $activityLog->id }}"
                                                    class="accordion-collapse collapse"
                                                    data-bs-parent="#activity-log-{{ $activityLog->id }}"
                                                >
                                                    <pre class="small bg-light p-3 mb-0"><code>{{ json_encode($activityLog->new_values_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></pre>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-secondary">ไม่มี payload</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="eccc-card p-5 text-center text-secondary">
        ยังไม่มีประวัติการใช้งาน
    </div>
@endforelse

@if ($activityLogs->hasPages())
    <div class="eccc-card px-4 py-3">
        {{ $activityLogs->links() }}
    </div>
@endif
@endsection
