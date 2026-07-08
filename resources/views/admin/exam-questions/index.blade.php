@extends('layouts.app')

@section('title', 'คำถามผู้เข้าสอบ')
@section('page-title', 'คำถามผู้เข้าสอบ')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">คำถามจากกรรมการคุมสอบ</h1>
        <p class="text-secondary mb-0">
            ติดตามและตอบคำถามจากสถานีคุมสอบระหว่างการสอบ
        </p>
    </div>
</div>

<div class="eccc-card p-4 mb-4">
    <form method="GET" action="{{ route('admin.exam-questions.index') }}">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="exam_session_id" class="form-label fw-semibold">รอบสอบ</label>
                <select class="form-select" id="exam_session_id" name="exam_session_id">
                    <option value="">ทุกรอบสอบ</option>
                    @foreach ($examSessions as $examSession)
                        <option value="{{ $examSession->id }}" @selected($filters['exam_session_id'] === $examSession->id)>
                            {{ $examSession->display_title }}
                        </option>
                    @endforeach
                </select>
            </div>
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
                    <th>ผู้ถาม</th>
                    <th>คำถาม</th>
                    <th>สถานะ</th>
                    <th>คำตอบ</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($questions as $question)
                    <tr>
                        <td style="min-width: 220px;">
                            <div class="fw-semibold">{{ $question->workstation_name }}</div>
                            <div class="small text-secondary">{{ $question->examSession?->display_title }}</div>
                            <div class="small text-secondary">{{ $question->asked_at->format('d/m/Y H:i') }}</div>
                        </td>
                        <td style="min-width: 320px;">
                            <div class="fw-semibold">
                                {{ $question->subject_code ?: 'ไม่ระบุรหัสชุดวิชา' }}
                            </div>
                            <div class="small text-secondary">{{ $question->question_type }}</div>
                            <div class="mt-1">{{ $question->question_text }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $question->status->badgeClass() }}">
                                {{ $question->status->label() }}
                            </span>
                        </td>
                        <td style="min-width: 340px;">
                            @if ($question->answer_text)
                                <div class="text-success fw-semibold mb-1">ตอบแล้ว</div>
                                <div>{{ $question->answer_text }}</div>
                                <div class="small text-secondary mt-1">
                                    {{ $question->answerer?->name }}
                                    @if ($question->answered_at)
                                        · {{ $question->answered_at->format('d/m/Y H:i') }}
                                    @endif
                                </div>
                            @else
                                <form
                                    method="POST"
                                    action="{{ route('admin.exam-questions.answer', $question) }}"
                                    class="d-grid gap-2"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                                    <input type="hidden" name="exam_session_id" value="{{ $filters['exam_session_id'] }}">
                                    <textarea
                                        class="form-control form-control-sm"
                                        name="answer_text"
                                        rows="3"
                                        maxlength="5000"
                                        placeholder="พิมพ์คำตอบ"
                                        required
                                    >{{ old('answer_text') }}</textarea>
                                    <button type="submit" class="btn btn-sm btn-eccc-primary">
                                        บันทึกคำตอบ
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-secondary py-5">
                            ยังไม่มีคำถามจากผู้เข้าสอบ
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($questions->hasPages())
        <div class="border-top px-4 py-3">
            {{ $questions->links() }}
        </div>
    @endif
</div>
@endsection
