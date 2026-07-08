@extends('layouts.app')

@section('title', 'ศูนย์ควบคุมสด')
@section('page-title', 'ศูนย์ควบคุมสด')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">ศูนย์ควบคุมหน้าจอภาพ</h1>
        <p class="text-secondary mb-0">
            ควบคุม Scene ปัจจุบันและข้อความแถบสื่อสารสดสำหรับรอบสอบ
        </p>
    </div>

    <form method="GET" action="{{ route('admin.control-center') }}" class="d-flex gap-2">
        <select
            class="form-select"
            name="exam_session_id"
            aria-label="เลือกรอบสอบ"
            onchange="this.form.submit()"
        >
            @forelse ($examSessions as $examSession)
                <option
                    value="{{ $examSession->id }}"
                    @selected($selectedExamSession?->is($examSession))
                >
                    {{ $examSession->display_title }}
                </option>
            @empty
                <option value="">ยังไม่มีรอบสอบ</option>
            @endforelse
        </select>
        @if ($selectedExamSession)
            <a
                class="btn btn-outline-secondary text-nowrap"
                href="{{ route('display.presentation', ['exam_session_id' => $selectedExamSession->id]) }}"
                target="_blank"
                rel="noopener"
            >
                <i class="bi bi-box-arrow-up-right me-1"></i>
                เปิด Display รอบนี้
            </a>
        @endif
    </form>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

@if ($selectedExamSession === null)
    <div class="eccc-card p-5 text-center">
        <div class="dashboard-stat-icon mb-3 mx-auto">
            <i class="bi bi-calendar-plus"></i>
        </div>
        <h2 class="h5 fw-bold">ยังไม่มีรอบสอบ</h2>
        <p class="text-secondary mb-4">
            สร้างรอบสอบก่อนเพื่อเริ่มใช้งานศูนย์ควบคุมสด
        </p>
        <a href="{{ route('admin.exam-sessions.create') }}" class="btn btn-eccc-primary">
            สร้างรอบสอบ
        </a>
    </div>
@else
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="eccc-card p-4 h-100">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Scene ปัจจุบัน</h2>
                        <p class="text-secondary mb-0">
                            {{ $selectedExamSession->display_title }}
                        </p>
                    </div>

                    <span class="badge {{ $selectedExamSession->status->badgeClass() }}">
                        {{ $selectedExamSession->status->label() }}
                    </span>
                </div>

                <div class="live-control-current mb-4">
                    <div class="text-secondary small">กำลังแสดง</div>
                    <div class="display-6 fw-bold">
                        {{ $displayState?->currentScene?->name_th ?? '-' }}
                    </div>
                    <div class="small text-secondary mt-2">
                        โหมด {{ $displayState?->mode?->label() ?? '-' }}
                        · อัปเดต {{ $displayState?->updated_at?->format('d/m/Y H:i') ?? '-' }}
                    </div>
                </div>

                <div class="row g-3">
                    @foreach ($scenes as $scene)
                        <div class="col-md-6">
                            <form
                                method="POST"
                                action="{{ route('admin.live-control.scene') }}"
                                class="h-100"
                            >
                                @csrf
                                <input type="hidden" name="exam_session_id" value="{{ $selectedExamSession->id }}">
                                <input type="hidden" name="scene_id" value="{{ $scene->id }}">

                                <button
                                    type="submit"
                                    class="scene-command-button w-100 h-100
                                        {{ $displayState?->current_scene_id === $scene->id ? 'active' : '' }}"
                                >
                                    <span class="scene-command-icon">
                                        <i class="bi {{ $scene->scene_type === \App\Enums\SceneType::EMERGENCY ? 'bi-exclamation-triangle' : 'bi-display' }}"></i>
                                    </span>
                                    <span>
                                        <span class="fw-bold d-block">{{ $scene->name_th }}</span>
                                        <span class="small">{{ $scene->scene_type->label() }}</span>
                                    </span>
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="eccc-card p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Live Communication Bar</h2>

                @if ($activeLiveMessage)
                    <div class="alert mb-3 {{ $activeLiveMessage->level === \App\Enums\LiveMessageLevel::EMERGENCY ? 'alert-danger' : 'alert-info' }}">
                        <div class="d-flex justify-content-between gap-3">
                            <div>
                                <span class="badge {{ $activeLiveMessage->level->badgeClass() }} mb-2">
                                    {{ $activeLiveMessage->level->label() }}
                                </span>
                                <div class="fw-semibold">{{ $activeLiveMessage->message }}</div>
                                <div class="small mt-1">
                                    ส่งเมื่อ {{ $activeLiveMessage->created_at->format('d/m/Y H:i') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.live-control.messages.disable', $activeLiveMessage) }}"
                    >
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="bi bi-x-circle me-2"></i>
                            ปิดข้อความปัจจุบัน
                        </button>
                    </form>

                    <form
                        method="POST"
                        action="{{ route('admin.live-control.messages.update', $activeLiveMessage) }}"
                        class="border-top mt-3 pt-3"
                    >
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="active-level" class="form-label fw-semibold">แก้ไขระดับข้อความ</label>
                            <select class="form-select" id="active-level" name="level" required>
                                @foreach ($levels as $level)
                                    <option value="{{ $level->value }}" @selected(old('level', $activeLiveMessage->level?->value) === $level->value)>
                                        {{ $level->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="active-message" class="form-label fw-semibold">แก้ไขข้อความ</label>
                            <textarea
                                class="form-control"
                                id="active-message"
                                name="message"
                                rows="3"
                                maxlength="500"
                                required
                            >{{ old('message', $activeLiveMessage->message) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-eccc-primary w-100">
                            <i class="bi bi-save me-2"></i>
                            บันทึกข้อความปัจจุบัน
                        </button>
                    </form>
                @else
                    <p class="text-secondary">
                        ยังไม่มีข้อความสื่อสารสดที่เปิดใช้งาน
                    </p>
                @endif
            </div>

            <div class="eccc-card p-4">
                <h2 class="h5 fw-bold mb-3">ส่งข้อความใหม่</h2>

                <form method="POST" action="{{ route('admin.live-control.messages.store') }}">
                    @csrf
                    <input type="hidden" name="exam_session_id" value="{{ $selectedExamSession->id }}">

                    <div class="mb-3">
                        <label for="level" class="form-label fw-semibold">ระดับข้อความ</label>
                        <select class="form-select" id="level" name="level" required>
                            @foreach ($levels as $level)
                                <option value="{{ $level->value }}" @selected(old('level') === $level->value)>
                                    {{ $level->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="message" class="form-label fw-semibold">ข้อความ</label>
                        <textarea
                            class="form-control"
                            id="message"
                            name="message"
                            rows="4"
                            maxlength="500"
                            required
                        >{{ old('message') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-eccc-primary w-100">
                        <i class="bi bi-send me-2"></i>
                        ส่งข้อความสด
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection
