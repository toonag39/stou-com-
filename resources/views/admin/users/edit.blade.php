@extends('layouts.app')

@section('title', 'แก้ไขผู้ใช้งาน')
@section('page-title', 'แก้ไขผู้ใช้งาน')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">แก้ไขผู้ใช้งาน</h1>
    <p class="text-secondary mb-0">
        ปรับบทบาท สถานะบัญชี และข้อมูลเข้าสู่ระบบ
    </p>
</div>

<div class="eccc-card p-4">
    <form
        method="POST"
        action="{{ route('admin.users.update', $managedUser) }}"
        novalidate
    >
        @method('PUT')
        @include('admin.users._form')
    </form>
</div>
@endsection
