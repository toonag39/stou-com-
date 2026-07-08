<?php

namespace App\Providers;

use App\Models\AppSetting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer('*', function ($view): void {
            $settings = AppSetting::publicValues();

            $view->with([
                'publicSettings' => $settings,
                'systemName' => $settings['system_name'] ?? 'ระบบควบคุมการสอบออนไลน์',
                'organizationName' => $settings['organization_name'] ?? 'มหาวิทยาลัยสุโขทัยธรรมาธิราช',
                'systemSubtitle' => $settings['system_subtitle'] ?? 'Project ORION',
                'systemDescription' => $settings['system_description'] ?? 'ระบบศูนย์ควบคุมการสื่อสารการสอบออนไลน์',
                'systemStatusLabel' => $settings['system_status_label'] ?? 'ระบบออนไลน์',
                'displayFooterText' => $settings['display_footer_text'] ?? 'ศูนย์ควบคุมการสอบออนไลน์',
            ]);
        });
    }
}
