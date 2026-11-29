<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Admin-only, read-only view of the audit trail.
 */
class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'user_id'   => ['nullable', 'integer'],
            'action'    => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to'   => ['nullable', 'date_format:Y-m-d'],
            'search'    => ['nullable', 'string', 'max:100'],
        ]);

        $logs = ActivityLog::with('user')
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($filters['date_from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d)->startOfDay()))
            ->when($filters['date_to'] ?? null, fn ($q, $d) => $q->where('created_at', '<', Carbon::parse($d)->addDay()->startOfDay()))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('description', 'like', '%' . $s . '%'))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $users   = User::orderBy('name')->get(['id', 'name']);
        $actions = ActivityLog::ACTIONS;

        return view('backend.admin.activity.index', compact('logs', 'users', 'actions', 'filters'));
    }
}
