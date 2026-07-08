@extends('layouts.app')

@section('title', 'สร้างรอบสอบ')
@section('page-title', 'สร้างรอบสอบ')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">สร้างรอบสอบ</h1>
    <p class="text-secondary mb-0">
        กำหนดข้อมูลหลัก เวลา และรหัสผ่านสำหรับ Viewer ของรอบสอบ
    </p>
</div>

<div class="eccc-card p-4">
    <form method="POST" action="{{ route('admin.exam-sessions.store') }}" novalidate>
        @include('admin.exam-sessions._form')
    </form>
</div>
@endsection
