<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\Modules\ModuleRegistry;
use App\Services\Settings\OperationalSettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly OperationalSettings $operations,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('portal', [
            'user' => $user,
            'modules' => $this->modules->visibleFor($user),
            'announcements' => Announcement::query()
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
            'maintenanceMessage' => $this->operations->maintenanceMessage(),
        ]);
    }
}
