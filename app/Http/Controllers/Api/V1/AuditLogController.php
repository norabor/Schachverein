<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('audit.view');
        $query = AuditLog::with('user')->latest('id');
        if ($action = $request->query('action')) {
            $query->where('action', 'like', $action.'%');
        }
        if ($userId = $request->query('user_id')) {
            $query->where('user_id', $userId);
        }
        if ($from = $request->query('from')) {
            $query->where('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->where('created_at', '<=', $to.' 23:59:59');
        }
        $page = $query->paginate(min((int) $request->query('per_page', 50), 200));

        return response()->json([
            'data' => collect($page->items())->map(fn ($l) => [
                'id' => $l->id, 'created_at' => $l->created_at->toIso8601String(), 'user' => $l->user?->name,
                'action' => $l->action, 'subject_type' => $l->subject_type, 'subject_id' => $l->subject_id,
                'details' => $l->details, 'ip_address' => $l->ip_address,
            ]),
            'meta' => ['total' => $page->total(), 'current_page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ]);
    }
}
