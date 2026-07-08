@extends('layouts.app')

@section('title', 'ตั้งค่าระบบ')
@section('page-title', 'ตั้งค่าระบบ')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">ตั้งค่าระบบ</h1>
        <p class="text-secondary mb-0">
            กำหนดค่าพื้นฐานที่ใช้ร่วมกันในระบบศูนย์ควบคุมการสอบออนไลน์
        </p>
    </div>
</div>

<form method="POST" action="{{ route('system.settings.update') }}">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-xl-8">
            @foreach ($settingsByGroup as $group => $settings)
                <div class="eccc-card p-4 mb-4">
                    <h2 class="h5 fw-bold mb-3">
                        @switch($group)
                            @case('display')
                                Display และ Viewer
                                @break
                            @case('voice')
                                เสียงประกาศ
                                @break
                            @default
                                ค่าทั่วไป
                        @endswitch
                    </h2>

                    <div class="row g-3">
                        @foreach ($settings as $setting)
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="setting-{{ $setting->key }}">
                                    {{ $setting->label }}
                                </label>

                                <input
                                    class="form-control @error('settings.'.$setting->key) is-invalid @enderror"
                                    id="setting-{{ $setting->key }}"
                                    name="settings[{{ $setting->key }}]"
                                    type="{{ in_array($setting->type, ['integer', 'decimal'], true) ? 'number' : 'text' }}"
                                    min="{{ $setting->type === 'integer' ? 1 : ($setting->type === 'decimal' ? 0.1 : null) }}"
                                    max="{{ $setting->type === 'decimal' ? 2 : null }}"
                                    step="{{ $setting->type === 'decimal' ? 0.05 : 1 }}"
                                    value="{{ old('settings.'.$setting->key, $setting->value) }}"
                                >

                                @if ($setting->description)
                                    <div class="form-text">{{ $setting->description }}</div>
                                @endif

                                @error('settings.'.$setting->key)
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="col-xl-4">
            <div class="eccc-card p-4 position-sticky" style="top: 96px;">
                <h2 class="h5 fw-bold mb-3">สถานะระบบ</h2>

                <dl class="row small mb-4">
                    <dt class="col-5 text-secondary fw-normal">Laravel</dt>
                    <dd class="col-7">{{ app()->version() }}</dd>

                    <dt class="col-5 text-secondary fw-normal">Database</dt>
                    <dd class="col-7">{{ config('database.default') }}</dd>

                    <dt class="col-5 text-secondary fw-normal">เวลา</dt>
                    <dd class="col-7">{{ now()->format('d/m/Y H:i:s') }}</dd>
                </dl>

                <button type="submit" class="btn btn-eccc-primary w-100">
                    <i class="bi bi-save me-1"></i>
                    บันทึกการตั้งค่า
                </button>
            </div>
        </div>
    </div>
</form>
@endsection
