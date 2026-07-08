@extends('layouts.app')

@section('title', 'เสียงประกาศ')
@section('page-title', 'เสียงประกาศ')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">ประกาศด้วยเสียง</h1>
        <p class="text-secondary mb-0">
            สร้างและเผยแพร่เสียงประกาศให้ Viewer เล่นไฟล์เสียง หรืออ่านออกเสียงด้วย browser speech synthesis
        </p>
    </div>
</div>

<div class="eccc-card p-4 mb-4">
    <form method="GET" action="{{ route('admin.voice-broadcasts.index') }}">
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
        <h2 class="h5 fw-bold mb-3">สร้างเสียงประกาศ</h2>

        <form method="POST" action="{{ route('admin.voice-broadcasts.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="exam_session_id" value="{{ $selectedExamSession->id }}">

            <div class="row g-3">
                <div class="col-md-7">
                    <label for="message_text" class="form-label fw-semibold">ข้อความเสียงประกาศ</label>
                    <textarea class="form-control @error('message_text') is-invalid @enderror" id="message_text" name="message_text" rows="4">{{ old('message_text') }}</textarea>
                    @error('message_text')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">ถ้าอัปโหลดไฟล์เสียง สามารถใช้ช่องนี้เป็นข้อความอธิบายประกาศได้</div>
                </div>

                <div class="col-md-3">
                    <label for="audio" class="form-label fw-semibold">ไฟล์เสียง .mp3/.wav</label>
                    <input class="form-control @error('audio') is-invalid @enderror" id="audio" name="audio" type="file" accept="audio/mpeg,audio/wav,audio/x-wav">
                    @error('audio')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">ขนาดไม่เกิน 20 MB</div>
                </div>

                <div class="col-md-2">
                    <label for="level" class="form-label fw-semibold">ระดับ</label>
                    <select class="form-select" id="level" name="level">
                        @foreach ($levels as $level)
                            <option value="{{ $level }}" @selected(old('level', 'notice') === $level)>{{ $level }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="d-grid d-md-flex justify-content-md-end mt-3">
                <button type="submit" class="btn btn-eccc-primary">บันทึกแบบร่าง</button>
            </div>
        </form>
    </div>

    <div class="eccc-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>ประกาศ</th>
                        <th>ระดับ</th>
                        <th>สถานะ</th>
                        <th>Playback</th>
                        <th>เวลาเผยแพร่</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($voiceBroadcasts as $voiceBroadcast)
                        <tr>
                            <td style="min-width: 360px;">
                                <div class="fw-semibold">{{ Str::limit($voiceBroadcast->message_text, 160) }}</div>
                                @if ($voiceBroadcast->audio_path)
                                    <audio class="mt-2 w-100" controls preload="none" src="{{ $voiceBroadcast->audioUrl() }}"></audio>
                                    <div class="small text-success mt-1">ไฟล์เสียง: {{ basename($voiceBroadcast->audio_path) }}</div>
                                @else
                                    <div class="small text-secondary">ชนิด: Browser TTS</div>
                                @endif
                                <div class="small text-secondary">สร้างเมื่อ {{ $voiceBroadcast->created_at?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td><span class="badge text-bg-info">{{ $voiceBroadcast->level }}</span></td>
                            <td>
                                <span @class([
                                    'badge',
                                    'text-bg-secondary' => $voiceBroadcast->status === 'draft',
                                    'text-bg-success' => $voiceBroadcast->status === 'published',
                                    'text-bg-dark' => $voiceBroadcast->status === 'cancelled',
                                ])>
                                    {{ $voiceBroadcast->status }}
                                </span>
                            </td>
                            <td>{{ $voiceBroadcast->playback_logs_count }}</td>
                            <td>{{ $voiceBroadcast->published_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    @if ($voiceBroadcast->status !== 'published')
                                        <form method="POST" action="{{ route('admin.voice-broadcasts.publish', $voiceBroadcast) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-eccc-primary" type="submit">เผยแพร่</button>
                                        </form>
                                    @endif

                                    @if ($voiceBroadcast->status !== 'cancelled')
                                        <form method="POST" action="{{ route('admin.voice-broadcasts.cancel', $voiceBroadcast) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-secondary" type="submit">ยกเลิก</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">ยังไม่มีเสียงประกาศ</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($voiceBroadcasts->hasPages())
            <div class="border-top px-4 py-3">
                {{ $voiceBroadcasts->links() }}
            </div>
        @endif
    </div>
@else
    <div class="eccc-card p-5 text-center text-secondary">
        ยังไม่มีรอบสอบสำหรับสร้างเสียงประกาศ
    </div>
@endif
@endsection
