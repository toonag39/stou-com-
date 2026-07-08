@extends('layouts.app')

@section('title', 'ผู้ใช้งานและสิทธิ์')
@section('page-title', 'ผู้ใช้งานและสิทธิ์')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">ผู้ใช้งานและสิทธิ์</h1>
        <p class="text-secondary mb-0">
            จัดการบัญชีผู้ใช้งานและบทบาทการเข้าถึงระบบ
        </p>
    </div>

    <a href="{{ route('admin.users.create') }}" class="btn btn-eccc-primary">
        <i class="bi bi-person-plus me-2"></i>
        เพิ่มผู้ใช้งาน
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="eccc-card p-4 mb-4">
    <form method="GET" action="{{ route('admin.users.index') }}">
        <div class="row g-3 align-items-end">
            <div class="col-lg-5">
                <label for="search" class="form-label fw-semibold">ค้นหา</label>
                <input
                    type="search"
                    class="form-control"
                    id="search"
                    name="search"
                    value="{{ $filters['search'] }}"
                    placeholder="ชื่อ, username หรืออีเมล"
                >
            </div>

            <div class="col-md-4 col-lg-3">
                <label for="role" class="form-label fw-semibold">บทบาท</label>
                <select class="form-select" id="role" name="role">
                    <option value="">ทุกบทบาท</option>
                    @foreach ($roles as $role)
                        <option
                            value="{{ $role->value }}"
                            @selected($filters['role'] === $role->value)
                        >
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 col-lg-2">
                <label for="status" class="form-label fw-semibold">สถานะ</label>
                <select class="form-select" id="status" name="status">
                    <option value="">ทุกสถานะ</option>
                    <option value="active" @selected($filters['status'] === 'active')>
                        ใช้งานอยู่
                    </option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>
                        ถูกระงับ
                    </option>
                </select>
            </div>

            <div class="col-md-4 col-lg-2 d-grid">
                <button type="submit" class="btn btn-outline-secondary">
                    <i class="bi bi-search me-2"></i>
                    ค้นหา
                </button>
            </div>
        </div>
    </form>
</div>

<div class="eccc-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">ผู้ใช้งาน</th>
                    <th scope="col">บทบาท</th>
                    <th scope="col">สถานะ</th>
                    <th scope="col">เข้าใช้ล่าสุด</th>
                    <th scope="col" class="text-end">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $managedUser)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $managedUser->name }}</div>
                            <div class="small text-secondary">
                                {{ $managedUser->username }} · {{ $managedUser->email }}
                            </div>
                        </td>
                        <td>{{ $managedUser->role->label() }}</td>
                        <td>
                            @if ($managedUser->is_active)
                                <span class="badge text-bg-success">ใช้งานอยู่</span>
                            @else
                                <span class="badge text-bg-secondary">ถูกระงับ</span>
                            @endif
                        </td>
                        <td>
                            @if ($managedUser->last_login_at)
                                <div>{{ $managedUser->last_login_at->format('d/m/Y H:i') }}</div>
                                <div class="small text-secondary">
                                    {{ $managedUser->last_login_ip ?? '-' }}
                                </div>
                            @else
                                <span class="text-secondary">ยังไม่เคยเข้าสู่ระบบ</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-2 justify-content-end">
                                <a
                                    href="{{ route('admin.users.edit', $managedUser) }}"
                                    class="btn btn-sm btn-outline-secondary"
                                >
                                    <i class="bi bi-pencil-square me-1"></i>
                                    แก้ไข
                                </a>

                                <form
                                    method="POST"
                                    action="{{ route('admin.users.toggle', $managedUser) }}"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="btn btn-sm {{ $managedUser->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                        @disabled(auth()->user()->is($managedUser))
                                    >
                                        <i class="bi {{ $managedUser->is_active ? 'bi-pause-circle' : 'bi-play-circle' }} me-1"></i>
                                        {{ $managedUser->is_active ? 'ระงับ' : 'เปิดใช้' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-5">
                            ไม่พบข้อมูลผู้ใช้งาน
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="border-top px-4 py-3">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection
