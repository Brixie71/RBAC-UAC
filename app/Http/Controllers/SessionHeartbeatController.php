<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionHeartbeatController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->session()->put('uac.last_activity_at', microtime(true));

        return response()->json([
            'ok' => true,
            'timeout_minutes' => (int) config('session.lifetime', 120),
        ]);
    }
}
