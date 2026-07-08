<?php

namespace App\Http\Controllers\Display;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PresentationDisplayController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('display.presentation', [
            'examSessionId' => $request->integer('exam_session_id') ?: null,
        ]);
    }
}
