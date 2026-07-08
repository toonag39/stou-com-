@extends('layouts.app')

@section('title', 'เพิ่มผู้ใช้งาน')
@section('page-title', 'เพิ่มผู้ใช้งาน')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">เพิ่มผู้ใช้งาน</h1>
    <p class="text-secondary mb-0">
        สร้างบัญชีสำหรับแอดมิน ผู้จัดการสอบ กรรมการตอบคำถาม หรือผู้บริหาร
    </p>
</div>

<div class="eccc-card p-4">
    <form method="POST" action="{{ route('admin.users.store') }}" novalidate>
        @include('admin.users._form')
    </form>
</div>
@endsection
