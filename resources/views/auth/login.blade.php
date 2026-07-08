@extends('layouts.guest')

@section('title', 'เข้าสู่ระบบ')

@section('content')
<div class="auth-page d-flex align-items-center py-5">
    <div class="container">
        <div class="row align-items-center justify-content-center g-5">

            <div class="col-lg-6 auth-brand-panel">
                <div class="auth-brand-mark mb-4" aria-hidden="true">
                    <i class="bi bi-broadcast-pin"></i>
                </div>

                <p class="text-uppercase fw-semibold text-warning mb-2">
                    {{ $systemSubtitle }}
                </p>

                <h1 class="display-5 fw-bold mb-3">
                    {{ $systemName }}
                </h1>

                <h2 class="h4 fw-normal mb-4">
                    {{ $systemDescription }}
                </h2>

                <p class="lead opacity-75 mb-0">
                    {{ $organizationName }}
                </p>
            </div>

            <div class="col-lg-5">
                <div class="card auth-card">
                    <div class="card-body p-4 p-md-5">
                        <div class="mb-4">
                            <h2 class="h3 fw-bold mb-2">
                                เข้าสู่ระบบ
                            </h2>

                            <p class="text-secondary mb-0">
                                สำหรับผู้ดูแลระบบ ผู้ควบคุมการสอบ
                                และผู้บริหาร
                            </p>
                        </div>

                        @if (session('success'))
                            <div
                                class="alert alert-success"
                                role="status"
                            >
                                <i class="bi bi-check-circle me-2"></i>
                                {{ session('success') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div
                                class="alert alert-danger"
                                role="alert"
                            >
                                <div class="d-flex gap-2">
                                    <i class="bi bi-exclamation-triangle"></i>

                                    <div>
                                        @foreach ($errors->all() as $error)
                                            <div>{{ $error }}</div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        <form
                            method="POST"
                            action="{{ route('login.store') }}"
                            novalidate
                        >
                            @csrf

                            <div class="mb-3">
                                <label
                                    for="username"
                                    class="form-label fw-semibold"
                                >
                                    ชื่อผู้ใช้งาน
                                </label>

                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-person"></i>
                                    </span>

                                    <input
                                        type="text"
                                        class="form-control
                                            @error('username') is-invalid @enderror"
                                        id="username"
                                        name="username"
                                        value="{{ old('username') }}"
                                        maxlength="100"
                                        autocomplete="username"
                                        autofocus
                                        required
                                        aria-describedby="username-help"
                                    >
                                </div>

                                <div
                                    id="username-help"
                                    class="form-text"
                                >
                                    ใช้ชื่อผู้ใช้งานที่ผู้ดูแลระบบกำหนด
                                </div>
                            </div>

                            <div class="mb-3">
                                <label
                                    for="password"
                                    class="form-label fw-semibold"
                                >
                                    รหัสผ่าน
                                </label>

                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-lock"></i>
                                    </span>

                                    <input
                                        type="password"
                                        class="form-control
                                            @error('password') is-invalid @enderror"
                                        id="password"
                                        name="password"
                                        maxlength="255"
                                        autocomplete="current-password"
                                        required
                                    >

                                    <button
                                        class="btn btn-outline-secondary"
                                        type="button"
                                        id="toggle-password"
                                        aria-label="แสดงหรือซ่อนรหัสผ่าน"
                                    >
                                        <i
                                            class="bi bi-eye"
                                            id="toggle-password-icon"
                                            aria-hidden="true"
                                        ></i>
                                    </button>
                                </div>
                            </div>

                            <div class="form-check mb-4">
                                <input
                                    type="hidden"
                                    name="remember"
                                    value="0"
                                >

                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    id="remember"
                                    @checked(old('remember'))
                                >

                                <label
                                    class="form-check-label"
                                    for="remember"
                                >
                                    จดจำการเข้าสู่ระบบบนอุปกรณ์นี้
                                </label>
                            </div>

                            <button
                                type="submit"
                                class="btn btn-eccc-primary w-100"
                            >
                                <i class="bi bi-box-arrow-in-right me-2"></i>
                                เข้าสู่ระบบ
                            </button>
                        </form>

                        <hr class="my-4">

                        <p class="auth-security-note mb-0">
                            <i class="bi bi-shield-lock me-1"></i>
                            ระบบจะบันทึกเวลาและข้อมูลการเข้าสู่ระบบ
                            เพื่อการตรวจสอบความปลอดภัย
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const button = document.getElementById('toggle-password');
        const input = document.getElementById('password');
        const icon = document.getElementById('toggle-password-icon');

        button?.addEventListener('click', () => {
            const isPassword = input.type === 'password';

            input.type = isPassword ? 'text' : 'password';

            icon.classList.toggle('bi-eye', !isPassword);
            icon.classList.toggle('bi-eye-slash', isPassword);
        });
    });
</script>
@endsection
