<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Who viewed or changed what, and when (REQ-006). Administrator only.
 */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with(['user', 'auditable'])->latest('created_at')->latest('id');

        if ($request->filled('action')) {
            $query->where('action', 'like', $request->query('action').'%');
        }

        return view('audit-log.index', [
            'logs' => $query->paginate(100)->withQueryString(),
            'action' => $request->query('action'),
        ]);
    }
}
