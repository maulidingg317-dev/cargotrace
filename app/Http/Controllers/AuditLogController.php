<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', \App\Models\User::class);

        $logs = AuditLog::query()
            ->with('user')
            ->when($request->input('action'), fn ($q, $action) => $q->where('action', 'like', "%{$action}%"))
            ->when($request->input('entity_type'), fn ($q, $type) => $q->where('entity_type', $type))
            ->when($request->input('user_id'), fn ($q, $id) => $q->where('user_id', $id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'filters' => $request->only(['action', 'entity_type', 'user_id']),
            'entityTypes' => AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type'),
        ]);
    }
}