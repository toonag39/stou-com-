@csrf

<div class="row g-3">
    <div class="col-md-4">
        <label for="academic_year" class="form-label fw-semibold">ปีการศึกษา</label>
        <input
            type="text"
            class="form-control @error('academic_year') is-invalid @enderror"
            id="academic_year"
            name="academic_year"
            value="{{ old('academic_year', $examSession->academic_year ?? '') }}"
            maxlength="10"
            placeholder="เช่น 2569"
            required
        >
        @error('academic_year')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="semester" class="form-label fw-semibold">ภาคการศึกษา</label>
        <select
            class="form-select @error('semester') is-invalid @enderror"
            id="semester"
            name="semester"
            required
        >
            @foreach (['ภาคต้น', 'ภาคปลาย'] as $semester)
                <option
                    value="{{ $semester }}"
                    @selected(old('semester', $examSession->semester ?? '') === $semester)
                >
                    {{ $semester }}
                </option>
            @endforeach
        </select>
        @error('semester')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="exam_type" class="form-label fw-semibold">ประเภทการสอบ</label>
        <select
            class="form-select @error('exam_type') is-invalid @enderror"
            id="exam_type"
            name="exam_type"
            required
        >
            @foreach (['สอบไล่', 'สอบซ่อม', 'สอบออนไลน์พิเศษ'] as $examType)
                <option
                    value="{{ $examType }}"
                    @selected(old('exam_type', $examSession->exam_type ?? '') === $examType)
                >
                    {{ $examType }}
                </option>
            @endforeach
        </select>
        @error('exam_type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="round_name" class="form-label fw-semibold">ชื่อรอบ</label>
        <input
            type="text"
            class="form-control @error('round_name') is-invalid @enderror"
            id="round_name"
            name="round_name"
            value="{{ old('round_name', $examSession->round_name ?? '') }}"
            maxlength="100"
            placeholder="เช่น รอบเช้า"
            required
        >
        @error('round_name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-8">
        <label for="display_title_preview" class="form-label fw-semibold">
            ชื่อรอบสอบที่แสดง
        </label>
        <input
            type="text"
            class="form-control"
            id="display_title_preview"
            value="{{ old('exam_type', $examSession->exam_type ?? 'สอบไล่') }} {{ old('semester', $examSession->semester ?? 'ภาคต้น') }} {{ old('academic_year', $examSession->academic_year ?? '') }} {{ old('round_name', $examSession->round_name ?? '') }}"
            readonly
            aria-readonly="true"
        >
    </div>

    <div class="col-md-3">
        <label for="exam_date" class="form-label fw-semibold">วันที่สอบ</label>
        <input
            type="date"
            class="form-control @error('exam_date') is-invalid @enderror"
            id="exam_date"
            name="exam_date"
            value="{{ old('exam_date', isset($examSession) ? $examSession->exam_date->format('Y-m-d') : '') }}"
            required
        >
        @error('exam_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3">
        <label for="start_time" class="form-label fw-semibold">เวลาเริ่มสอบ</label>
        <input
            type="datetime-local"
            class="form-control @error('start_time') is-invalid @enderror"
            id="start_time"
            name="start_time"
            value="{{ old('start_time', isset($examSession) ? $examSession->start_time->format('Y-m-d\TH:i') : '') }}"
            required
        >
        @error('start_time')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3">
        <label for="end_time" class="form-label fw-semibold">เวลาสิ้นสุดสอบ</label>
        <input
            type="datetime-local"
            class="form-control @error('end_time') is-invalid @enderror"
            id="end_time"
            name="end_time"
            value="{{ old('end_time', isset($examSession) ? $examSession->end_time->format('Y-m-d\TH:i') : '') }}"
            required
        >
        @error('end_time')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3">
        <label for="submission_end_time" class="form-label fw-semibold">เวลาสิ้นสุดส่งข้อสอบ</label>
        <input
            type="datetime-local"
            class="form-control @error('submission_end_time') is-invalid @enderror"
            id="submission_end_time"
            name="submission_end_time"
            value="{{ old('submission_end_time', isset($examSession) ? $examSession->submission_end_time->format('Y-m-d\TH:i') : '') }}"
            required
        >
        @error('submission_end_time')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="viewer_shared_password" class="form-label fw-semibold">
            รหัสผ่าน Viewer
            @isset($examSession)
                <span class="text-secondary fw-normal">(เว้นว่างหากไม่เปลี่ยน)</span>
            @endisset
        </label>
        <input
            type="password"
            class="form-control @error('viewer_shared_password') is-invalid @enderror"
            id="viewer_shared_password"
            name="viewer_shared_password"
            maxlength="255"
            autocomplete="new-password"
            @empty($examSession) required @endempty
        >
        @error('viewer_shared_password')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const fields = [
                document.getElementById('exam_type'),
                document.getElementById('semester'),
                document.getElementById('academic_year'),
                document.getElementById('round_name'),
            ];
            const preview = document.getElementById('display_title_preview');

            const updatePreview = () => {
                preview.value = fields
                    .map((field) => field?.value?.trim())
                    .filter(Boolean)
                    .join(' ');
            };

            fields.forEach((field) => {
                field?.addEventListener('input', updatePreview);
                field?.addEventListener('change', updatePreview);
            });

            updatePreview();
        });
    </script>
@endpush

<div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
    <a href="{{ route('admin.exam-sessions.index') }}" class="btn btn-outline-secondary">
        ยกเลิก
    </a>
    <button type="submit" class="btn btn-eccc-primary">
        <i class="bi bi-save me-2"></i>
        บันทึกข้อมูล
    </button>
</div>
