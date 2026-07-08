<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VoiceBroadcast;
use App\Services\ViewerSessionService;
use App\Services\VoiceBroadcastService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoicePlaybackController extends Controller
{
    public function __construct(
        private readonly ViewerSessionService $viewerSessionService,
        private readonly VoiceBroadcastService $voiceBroadcastService,
    ) {}

    public function store(Request $request, VoiceBroadcast $voiceBroadcast): JsonResponse
    {
        $plainToken = $request->bearerToken()
            ?: ($request->hasSession() ? $request->session()->get('viewer_session_token') : null);

        $viewerSession = $this->viewerSessionService->findByPlainToken($plainToken);

        if ($viewerSession === null) {
            return response()->json(['status' => 'unauthenticated'], 401);
        }

        $validated = $request->validate([
            'playback_status' => ['required', Rule::in(['played', 'failed', 'skipped'])],
            'error_message' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->voiceBroadcastService->recordPlayback(
            voiceBroadcast: $voiceBroadcast,
            viewerSession: $viewerSession,
            status: $validated['playback_status'],
            errorMessage: $validated['error_message'] ?? null,
        );

        return response()->json(['status' => 'ok']);
    }
}
