<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->hasRole(Role::Admin), 403);

        $logs = ActivityLog::with('user')
            ->when($request->action, fn ($q, $a) => $q->where('action', $a))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('activity-logs.index', compact('logs'));
    }
}