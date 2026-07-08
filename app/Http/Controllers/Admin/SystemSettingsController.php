<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemSettingsController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function edit(): View
    {
        $settings = $this->settings();

        return view('admin.system-settings.edit', [
            'settingsByGroup' => $settings->groupBy('group'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = $this->settings();
        $rules = ['settings' => ['required', 'array']];

        foreach ($settings as $setting) {
            $rules["settings.{$setting->key}"] = match ($setting->type) {
                'integer' => ['nullable', 'integer', 'min:1', 'max:3600'],
                'decimal' => ['nullable', 'numeric', 'min:0.1', 'max:2'],
                default => ['nullable', 'string', 'max:5000'],
            };
        }

        $validated = $request->validate($rules);

        $oldValues = $settings->pluck('value', 'key')->all();
        $newValues = [];

        foreach ($settings as $setting) {
            $value = $validated['settings'][$setting->key] ?? null;

            if ($setting->type === 'integer') {
                $value = (string) max(1, (int) $value);
            }

            if ($setting->type === 'decimal') {
                $value = (string) max(0.1, min(2.0, (float) $value));
            }

            $setting->update(['value' => $value]);
            $newValues[$setting->key] = $value;
        }

        $this->auditLogService->record(
            action: 'system_settings.update',
            module: 'system_settings',
            oldValues: $oldValues,
            newValues: $newValues,
            request: $request,
        );

        return redirect()
            ->route('system.settings')
            ->with('success', 'บันทึกการตั้งค่าระบบเรียบร้อยแล้ว');
    }

    private function settings()
    {
        foreach (AppSetting::defaults() as $setting) {
            $model = AppSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                $setting,
            );

            $model->forceFill([
                'type' => $setting['type'],
                'group' => $setting['group'],
                'label' => $setting['label'],
                'description' => $setting['description'],
            ])->save();
        }

        return AppSetting::query()
            ->orderBy('group')
            ->orderBy('id')
            ->get();
    }
}
