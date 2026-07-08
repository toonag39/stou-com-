@extends('layouts.app')

@section('title', 'แก้ไขรอบสอบ')
@section('page-title', 'แก้ไขรอบสอบ')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">แก้ไขรอบสอบ</h1>
    <p class="text-secondary mb-0">
        ปรับข้อมูลรอบสอบและเวลาที่ใช้คำนวณ countdown จากฝั่ง server
    </p>
</div>

<div class="eccc-card p-4">
    <form
        method="POST"
        action="{{ route('admin.exam-sessions.update', $examSession) }}"
        novalidate
    >
        @method('PUT')
        @include('admin.exam-sessions._form')
    </form>
</div>
@endsection
