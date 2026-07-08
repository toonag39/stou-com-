<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AutoPlaylistController;
use App\Http\Controllers\Admin\ContactChannelController;
use App\Http\Controllers\Admin\ExamQuestionController;
use App\Http\Controllers\Admin\ExamSessionController;
use App\Http\Controllers\Admin\LiveControlController;
use App\Http\Controllers\Admin\ProblemReportController;
use App\Http\Controllers\Admin\SystemSettingsController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\VoiceBroadcastController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Display\PresentationDisplayController;
use App\Http\Controllers\Viewer\ViewerAuthController;
use App\Http\Controllers\Viewer\ViewerDashboardController;
use App\Http\Controllers\Viewer\ViewerDutyController;
use App\Http\Controllers\Viewer\ViewerExamQuestionController;
use App\Http\Controllers\Viewer\ViewerProblemReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/display', PresentationDisplayController::class)
    ->name('display.presentation');

Route::prefix('viewer')
    ->name('viewer.')
    ->group(function (): void {
        Route::get('/login', [ViewerAuthController::class, 'create'])
            ->name('login');

        Route::post('/login', [ViewerAuthController::class, 'store'])
            ->name('login.store');

        Route::get('/dashboard', ViewerDashboardController::class)
            ->name('dashboard');

        Route::post('/enter-duty', ViewerDutyController::class)
            ->name('enter-duty');

        Route::post('/problems', [ViewerProblemReportController::class, 'store'])
            ->name('problems.store');

        Route::post('/questions', [ViewerExamQuestionController::class, 'store'])
            ->name('questions.store');

        Route::post('/logout', [ViewerAuthController::class, 'destroy'])
            ->name('logout');
    });

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [
        AuthenticatedSessionController::class,
        'create',
    ])->name('login');

    Route::post('/login', [
        AuthenticatedSessionController::class,
        'store',
    ])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)
        ->name('dashboard');

    Route::post('/logout', [
        AuthenticatedSessionController::class,
        'destroy',
    ])->name('logout');

    Route::middleware('role:system_admin,management_admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::get('/control-center', [LiveControlController::class, 'index'])
                ->name('control-center');

            Route::post('/live-control/scene', [
                LiveControlController::class,
                'changeScene',
            ])->name('live-control.scene');

            Route::post('/live-control/messages', [
                LiveControlController::class,
                'publishMessage',
            ])->name('live-control.messages.store');

            Route::patch('/live-control/messages/{liveMessage}/disable', [
                LiveControlController::class,
                'disableMessage',
            ])->name('live-control.messages.disable');

            Route::patch('/live-control/messages/{liveMessage}', [
                LiveControlController::class,
                'updateMessage',
            ])->name('live-control.messages.update');

            Route::get('/announcements', [AnnouncementController::class, 'index'])
                ->name('announcements.index');

            Route::post('/text-announcements', [AnnouncementController::class, 'storeText'])
                ->name('text-announcements.store');

            Route::put('/text-announcements/{textAnnouncement}', [AnnouncementController::class, 'updateText'])
                ->name('text-announcements.update');

            Route::post('/text-announcements/{textAnnouncement}/copy', [AnnouncementController::class, 'copyText'])
                ->name('text-announcements.copy');

            Route::post('/text-announcements/{textAnnouncement}/toggle', [AnnouncementController::class, 'toggleText'])
                ->name('text-announcements.toggle');

            Route::post('/image-announcements', [AnnouncementController::class, 'storeImage'])
                ->name('image-announcements.store');

            Route::put('/image-announcements/{imageAnnouncement}', [AnnouncementController::class, 'updateImage'])
                ->name('image-announcements.update');

            Route::post('/image-announcements/{imageAnnouncement}/copy', [AnnouncementController::class, 'copyImage'])
                ->name('image-announcements.copy');

            Route::post('/image-announcements/{imageAnnouncement}/toggle', [AnnouncementController::class, 'toggleImage'])
                ->name('image-announcements.toggle');

            Route::get('/voice-broadcasts', [VoiceBroadcastController::class, 'index'])
                ->name('voice-broadcasts.index');

            Route::post('/voice-broadcasts', [VoiceBroadcastController::class, 'store'])
                ->name('voice-broadcasts.store');

            Route::post('/voice-broadcasts/{voiceBroadcast}/publish', [VoiceBroadcastController::class, 'publish'])
                ->name('voice-broadcasts.publish');

            Route::post('/voice-broadcasts/{voiceBroadcast}/cancel', [VoiceBroadcastController::class, 'cancel'])
                ->name('voice-broadcasts.cancel');

            Route::get('/auto-playlists', [AutoPlaylistController::class, 'index'])
                ->name('auto-playlists.index');

            Route::post('/auto-playlists', [AutoPlaylistController::class, 'store'])
                ->name('auto-playlists.store');

            Route::post('/auto-playlists/{autoPlaylist}/activate', [AutoPlaylistController::class, 'activate'])
                ->name('auto-playlists.activate');

            Route::post('/auto-playlists/{autoPlaylist}/deactivate', [AutoPlaylistController::class, 'deactivate'])
                ->name('auto-playlists.deactivate');

            Route::get('/contact-channels', [ContactChannelController::class, 'index'])
                ->name('contact-channels.index');

            Route::post('/contact-channels', [ContactChannelController::class, 'store'])
                ->name('contact-channels.store');

            Route::put('/contact-channels/{contactChannel}', [ContactChannelController::class, 'update'])
                ->name('contact-channels.update');

            Route::post('/contact-channels/{contactChannel}/toggle', [ContactChannelController::class, 'toggle'])
                ->name('contact-channels.toggle');

            Route::resource('exam-sessions', ExamSessionController::class)
                ->parameters(['exam-sessions' => 'examSession'])
                ->except(['destroy']);

            Route::post(
                'exam-sessions/{examSession}/copy',
                [ExamSessionController::class, 'copy']
            )->name('exam-sessions.copy');

            Route::patch(
                'exam-sessions/{examSession}/start',
                [ExamSessionController::class, 'start']
            )->name('exam-sessions.start');

            Route::patch(
                'exam-sessions/{examSession}/pause',
                [ExamSessionController::class, 'pause']
            )->name('exam-sessions.pause');

            Route::patch(
                'exam-sessions/{examSession}/resume',
                [ExamSessionController::class, 'resume']
            )->name('exam-sessions.resume');

            Route::patch(
                'exam-sessions/{examSession}/end',
                [ExamSessionController::class, 'end']
            )->name('exam-sessions.end');

            Route::delete(
                'exam-sessions/{examSession}',
                [ExamSessionController::class, 'destroy']
            )->name('exam-sessions.destroy');

            Route::get('/problems', [ProblemReportController::class, 'index'])
                ->name('problem-reports.index');

            Route::patch('/problems/{problemReport}', [
                ProblemReportController::class,
                'update',
            ])->name('problem-reports.update');
        });

    Route::middleware('role:system_admin,management_admin,question_committee')
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::get('/questions', [ExamQuestionController::class, 'index'])
                ->name('exam-questions.index');

            Route::patch('/questions/{examQuestion}', [ExamQuestionController::class, 'answer'])
                ->name('exam-questions.answer');
        });

    Route::middleware('role:system_admin')
        ->prefix('system')
        ->name('system.')
        ->group(function (): void {
            Route::get('/settings', [SystemSettingsController::class, 'edit'])
                ->name('settings');

            Route::put('/settings', [SystemSettingsController::class, 'update'])
                ->name('settings.update');
        });

    Route::middleware('role:system_admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::resource('users', UserManagementController::class)
                ->except(['show', 'destroy']);

            Route::patch(
                'users/{user}/toggle',
                [UserManagementController::class, 'toggle']
            )->name('users.toggle');

            Route::get('/activity-logs', [ActivityLogController::class, 'index'])
                ->name('activity-logs.index');
        });
});
