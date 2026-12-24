<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Records a signed-in user's dismissal of a dismissible announcement banner.
 */
class AnnouncementDismissalController extends Controller
{
    public function __invoke(Request $request, Announcement $announcement): JsonResponse|RedirectResponse
    {
        if (! $announcement->dismissible) {
            abort(403);
        }

        DB::table('announcement_dismissals')->insertOrIgnore([
            'announcement_id' => $announcement->getKey(),
            'user_id' => (int) $request->user()->getKey(),
            'dismissed_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['dismissed' => true]);
        }

        return back();
    }
}
