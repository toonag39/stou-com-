@extends('layouts.app')

@section('title', 'Dashboard ผู้บริหาร')
@section('page-title', 'Dashboard ผู้บริหาร')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">
        ภาพรวมการดำเนินงาน
    </h1>

    <p class="text-secondary mb-0">
        สรุปสถานการณ์รอบสอบ สถานีผู้คุมสอบ และปัญหาที่ต้องติดตาม
    </p>
</div>

<div class="row g-4">
    <div class="col-sm-6 col-xl-3">
        <div class="eccc-card dashboard-stat p-4 h-100">
            <div class="dashboard-stat-icon mb-3">
                <i class="bi bi-calendar-check"></i>
            </div>

            <div class="text-secondary">สถานะการสอบ</div>
            <div class="h4 fw-bold mt-2 mb-1">
                {{ $currentExamSession?->status->label() ?? 'ยังไม่มีรอบสอบ' }}
            </div>
            <div class="small text-secondary">
                {{ $activeExamSessionsCount }} รอบที่กำลังดำเนินการ
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="eccc-card dashboard-stat p-4 h-100">
            <div class="dashboard-stat-icon mb-3">
                <i class="bi bi-display"></i>
            </div>

            <div class="text-secondary">สถานีออนไลน์</div>
            <div class="display-6 fw-bold mt-2 mb-1">{{ $onlineViewersCount }}</div>
            <div class="small text-secondary">นับจากรอบสอบปัจจุบัน</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="eccc-card dashboard-stat p-4 h-100">
            <div class="dashboard-stat-icon mb-3">
                <i class="bi bi-exclamation-circle"></i>
            </div>

            <div class="text-secondary">ปัญหาที่ยังเปิดอยู่</div>
            <div class="display-6 fw-bold mt-2 mb-1">{{ $openProblemsCount }}</div>
            <div class="small text-secondary">รอรับเรื่องหรือกำลังดำเนินการ</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="eccc-card dashboard-stat p-4 h-100">
            <div class="dashboard-stat-icon mb-3">
                <i class="bi bi-exclamation-triangle"></i>
            </div>

            <div class="text-secondary">ปัญหาระดับวิกฤต</div>
            <div class="display-6 fw-bold mt-2 mb-1">{{ $criticalOpenProblemsCount }}</div>
            <div class="small text-secondary">ต้องติดตามเป็นพิเศษ</div>
        </div>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-lg-5">
        <div class="eccc-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">
                รอบสอบปัจจุบัน
            </h2>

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

    <div class="col-lg-7">
        <div class="eccc-card p-4 h-100">
            <h2 class="h5 fw-bold mb-3">
                สถานะปัญหา
            </h2>

            <div class="row g-3">
                <div class="col-sm-4">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="text-secondary small">ใหม่</div>
                        <div class="h3 fw-bold mb-0">{{ $problemStatusCounts['new'] }}</div>
                    </div>
                </div>

                <div class="col-sm-4">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="text-secondary small">กำลังดำเนินการ</div>
                        <div class="h3 fw-bold mb-0">{{ $problemStatusCounts['in_progress'] }}</div>
                    </div>
                </div>

                <div class="col-sm-4">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="text-secondary small">แก้ไขแล้ว</div>
                        <div class="h3 fw-bold mb-0">{{ $problemStatusCounts['resolved'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="eccc-card p-4 mt-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">
                ปัญหาล่าสุด
            </h2>

            <p class="text-secondary mb-0">
                รายการล่าสุดจาก Viewer เพื่อให้ผู้บริหารติดตามสถานการณ์ได้ทันที
            </p>
        </div>
    </div>

    @if ($recentProblemReports->isEmpty())
        <p class="text-secondary mb-0">
            ยังไม่มีรายงานปัญหา
        </p>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">เวลา</th>
                        <th scope="col">สถานี</th>
                        <th scope="col">รายละเอียด</th>
                        <th scope="col">ความเร่งด่วน</th>
                        <th scope="col">สถานะ</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($recentProblemReports as $problemReport)
                        <tr>
                            <td class="text-nowrap">
                                {{ $problemReport->received_at?->format('d/m/Y H:i') }}
                            </td>
                            <td>{{ $problemReport->reporter_workstation }}</td>
                            <td>
                                <div class="fw-semibold">{{ $problemReport->problem_type }}</div>
                                <div class="text-secondary small">{{ $problemReport->description }}</div>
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
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
