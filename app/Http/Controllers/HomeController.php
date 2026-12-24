<?php

namespace App\Http\Controllers;

use App\Models\System;
use App\Models\User;
use App\Services\Theme\ThemePolicyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly ThemePolicyService $themes,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user()->load(['levels', 'roleAssignment.role']);

        $systems = System::query()
            ->whereIn('system_id', $user->levelAssignments()->select('system_id'))
            ->orderBy('system_code')
            ->get(['system_id', 'system_name', 'system_code']);

        $notificationsToday = $user->userNotifications()
            ->received()
            ->whereDate('created_at', today()->toDateString())
            ->count();

        return view('home', [
            'user' => $user,
            'widgets' => $this->themes->dashboardConfiguration($user),
            'kpis' => [
                'users' => User::query()->count(),
                'notifications_today' => $notificationsToday,
                'systems' => $systems->count(),
                'system_codes' => $systems->pluck('system_code')->all(),
            ],
        ]);
    }
}
