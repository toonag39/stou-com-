<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DisplayFeedService;
use App\Services\ViewerSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ViewerCurrentController extends Controller
{
    public function __construct(
        private readonly ViewerSessionService $viewerSessionService,
        private readonly DisplayFeedService $displayFeedService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $plainToken = $request->bearerToken()
            ?: ($request->hasSession() ? $request->session()->get('viewer_session_token') : null);

        $viewerSession = $this->viewerSessionService->findByPlainToken($plainToken);

        if ($viewerSession === null) {
            return response()->json([
                'status' => 'unauthenticated',
                'server_time' => now()->toIso8601String(),
            ], 401);
        }

        $this->viewerSessionService->touch($viewerSession, $request);

        $feed = $this->displayFeedService->current($viewerSession->exam_session_id);
        $feed['viewer_session'] = [
            'id' => $viewerSession->id,
            'workstation_name' => $viewerSession->workstation_name,
            'status' => [
                'value' => $viewerSession->status?->value,
                'label' => $viewerSession->status?->label(),
            ],
            'duty_started_at' => $viewerSession->duty_started_at?->toIso8601String(),
            'audio_enabled' => $viewerSession->audio_enabled,
            'last_seen_at' => $viewerSession->last_seen_at?->toIso8601String(),
        ];

        return response()->json($feed);
    }
}
