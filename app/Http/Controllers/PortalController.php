<?php

namespace App\Http\Controllers;

use App\Services\Modules\ModuleRegistry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(
        private readonly ModuleRegistry $modules,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('portal', [
            'user' => $user,
            'modules' => $this->modules->visibleFor($user),
        ]);
    }
}
