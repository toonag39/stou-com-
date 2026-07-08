@extends('layouts.app')

@section('title', 'ภาพรวมกรรมการตอบคำถาม')
@section('page-title', 'ภาพรวมกรรมการตอบคำถาม')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">ภาพรวมกรรมการตอบคำถาม</h1>
        <p class="text-secondary mb-0">
            เข้าถึงรายการคำถามจากสถานีคุมสอบและบันทึกคำตอบสำหรับผู้เข้าสอบ
        </p>
    </div>

    <a href="{{ route('admin.exam-questions.index') }}" class="btn btn-eccc-primary">
        <i class="bi bi-chat-square-text me-2"></i>
        เปิดรายการคำถาม
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="eccc-card p-4 h-100">
            <div class="d-flex align-items-start gap-3">
                <div class="viewer-tile-icon">
                    <i class="bi bi-chat-square-text"></i>
                </div>

                <div>
                    <h2 class="h5 fw-bold mb-2">งานหลักของกรรมการตอบคำถาม</h2>
                    <p class="text-secondary mb-3">
                        ตรวจสอบคำถามที่ส่งจากกรรมการคุมสอบ ตอบคำถามตามแนวปฏิบัติ
                        และติดตามสถานะคำถามที่ดำเนินการแล้ว
                    </p>

                    <a href="{{ route('admin.exam-questions.index') }}" class="btn btn-outline-secondary">
                        ไปที่คำถามผู้เข้าสอบ
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="eccc-card p-4 h-100">
            <div class="small text-secondary mb-1">สิทธิ์การใช้งาน</div>
            <h2 class="h5 fw-bold mb-3">{{ auth()->user()->role->label() }}</h2>
            <p class="text-secondary mb-0">
                บัญชีนี้เข้าถึงเฉพาะเมนูคำถามผู้เข้าสอบ ไม่สามารถจัดการรอบสอบ
                ศูนย์ควบคุมสด ผู้ใช้งาน หรือการตั้งค่าระบบ
            </p>
        </div>
    </div>
</div>
@endsection
