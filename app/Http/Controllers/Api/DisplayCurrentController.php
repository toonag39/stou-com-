<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DisplayFeedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DisplayCurrentController extends Controller
{
    public function __construct(
        private readonly DisplayFeedService $displayFeedService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(
            $this->displayFeedService->current(
                examSessionId: $request->integer('exam_session_id') ?: null,
            ),
        );
    }
}
