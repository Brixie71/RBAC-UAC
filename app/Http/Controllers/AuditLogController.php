<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(): View
    {
        $logs = AuditLog::query()
            ->with('actor')
            ->latest('id')
            ->paginate(20);

        return view('audit-logs.index', [
            'logs' => $logs,
        ]);
    }
}
