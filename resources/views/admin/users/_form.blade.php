@csrf

<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label fw-semibold">ชื่อ-สกุล</label>
        <input
            type="text"
            class="form-control @error('name') is-invalid @enderror"
            id="name"
            name="name"
            value="{{ old('name', $managedUser->name ?? '') }}"
            maxlength="255"
            required
        >
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="username" class="form-label fw-semibold">ชื่อผู้ใช้งาน</label>
        <input
            type="text"
            class="form-control @error('username') is-invalid @enderror"
            id="username"
            name="username"
            value="{{ old('username', $managedUser->username ?? '') }}"
            maxlength="100"
            autocomplete="username"
            required
        >
        @error('username')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label fw-semibold">อีเมล</label>
        <input
            type="email"
            class="form-control @error('email') is-invalid @enderror"
            id="email"
            name="email"
            value="{{ old('email', $managedUser->email ?? '') }}"
            maxlength="255"
            autocomplete="email"
            required
        >
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="role" class="form-label fw-semibold">บทบาท</label>
        <select
            class="form-select @error('role') is-invalid @enderror"
            id="role"
            name="role"
            required
        >
            @foreach ($roles as $role)
                <option
                    value="{{ $role->value }}"
                    @selected(old('role', ($managedUser->role ?? null)?->value) === $role->value)
                >
                    {{ $role->label() }}
                </option>
            @endforeach
        </select>
        @error('role')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="password" class="form-label fw-semibold">
            รหัสผ่าน
            @isset($managedUser)
                <span class="text-secondary fw-normal">(เว้นว่างหากไม่เปลี่ยน)</span>
            @endisset
        </label>
        <input
            type="password"
            class="form-control @error('password') is-invalid @enderror"
            id="password"
            name="password"
            maxlength="255"
            autocomplete="new-password"
            @empty($managedUser) required @endempty
        >
        @error('password')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="password_confirmation" class="form-label fw-semibold">
            ยืนยันรหัสผ่าน
        </label>
        <input
            type="password"
            class="form-control"
            id="password_confirmation"
            name="password_confirmation"
            maxlength="255"
            autocomplete="new-password"
            @empty($managedUser) required @endempty
        >
    </div>

    <div class="col-12">
        <div class="form-check form-switch">
            <input
                type="hidden"
                name="is_active"
                value="0"
            >
            <input
                class="form-check-input"
                type="checkbox"
                role="switch"
                id="is_active"
                name="is_active"
                value="1"
                @checked(old('is_active', $managedUser->is_active ?? true))
            >
            <label class="form-check-label fw-semibold" for="is_active">
                เปิดใช้งานบัญชี
            </label>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
        ยกเลิก
    </a>
    <button type="submit" class="btn btn-eccc-primary">
        <i class="bi bi-save me-2"></i>
        บันทึกข้อมูล
    </button>
</div>
