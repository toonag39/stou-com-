@extends('layouts.app')

@section('title', 'Auto Playlist')
@section('page-title', 'Auto Playlist')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">รายการนำเสนออัตโนมัติ</h1>
        <p class="text-secondary mb-0">
            กำหนดลำดับ scene และเวลาการแสดงผลอัตโนมัติสำหรับจอ Display
        </p>
    </div>
</div>

<div class="eccc-card p-4 mb-4">
    <form method="GET" action="{{ route('admin.auto-playlists.index') }}">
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
        <h2 class="h5 fw-bold mb-3">สร้าง Playlist</h2>

        <form method="POST" action="{{ route('admin.auto-playlists.store') }}">
            @csrf
            <input type="hidden" name="exam_session_id" value="{{ $selectedExamSession->id }}">

            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">ชื่อ Playlist</label>
                <input class="form-control" id="name" name="name" value="{{ old('name', 'Default Auto Playlist') }}" required>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ใช้</th>
                            <th>Scene</th>
                            <th style="width: 180px;">Duration (วินาที)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($scenes as $index => $scene)
                            <tr>
                                <td>
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        name="items[{{ $index }}][scene_id]"
                                        value="{{ $scene->id }}"
                                        checked
                                    >
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $scene->name_th }}</div>
                                    <div class="small text-secondary">{{ $scene->code }} / {{ $scene->scene_type->label() }}</div>
                                </td>
                                <td>
                                    <input
                                        class="form-control"
                                        type="number"
                                        name="items[{{ $index }}][duration_seconds]"
                                        min="5"
                                        max="3600"
                                        value="15"
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-grid d-md-flex justify-content-md-end mt-3">
                <button type="submit" class="btn btn-eccc-primary">บันทึก Playlist</button>
            </div>
        </form>
    </div>

    <div class="eccc-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Playlist</th>
                        <th>สถานะ</th>
                        <th>Scenes</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($playlists as $playlist)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $playlist->name }}</div>
                                <div class="small text-secondary">สร้างเมื่อ {{ $playlist->created_at?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $playlist->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ $playlist->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน' }}
                                </span>
                            </td>
                            <td>
                                @foreach ($playlist->items->sortBy('display_order') as $item)
                                    <div class="small">
                                        {{ $item->display_order }}.
                                        {{ $item->scene?->name_th }}
                                        ({{ $item->duration_seconds }}s)
                                    </div>
                                @endforeach
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    @if (! $playlist->is_active)
                                        <form method="POST" action="{{ route('admin.auto-playlists.activate', $playlist) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-eccc-primary" type="submit">เปิดใช้งาน</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.auto-playlists.deactivate', $playlist) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-secondary" type="submit">ปิด</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-5">ยังไม่มี Auto Playlist</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="eccc-card p-5 text-center text-secondary">
        ยังไม่มีรอบสอบสำหรับสร้าง Auto Playlist
    </div>
@endif
@endsection
