<?php

use App\Http\Controllers\Api\DisplayCurrentController;
use App\Http\Controllers\Api\ViewerCurrentController;
use App\Http\Controllers\Api\VoicePlaybackController;
use Illuminate\Support\Facades\Route;

Route::get('/display/current', DisplayCurrentController::class)
    ->name('api.display.current');

Route::get('/viewer/current', ViewerCurrentController::class)
    ->name('api.viewer.current');

Route::post('/voice-broadcasts/{voiceBroadcast}/playback', [VoicePlaybackController::class, 'store'])
    ->name('api.voice-broadcasts.playback');
