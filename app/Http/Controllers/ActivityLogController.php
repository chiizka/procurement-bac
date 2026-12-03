<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use App\Models\PurchaseRequest;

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

    public function forPurchaseRequest(Request $request, PurchaseRequest $purchaseRequest)
    {
        abort_unless($request->user()?->hasRole(Role::Bac, Role::Admin), 403);

        // A group PR also shows the logs of the PRs inside it.
        $ids = $purchaseRequest->members()->pluck('id')->push($purchaseRequest->id);

        $logs = ActivityLog::with('user')
            ->whereIn('purchase_request_id', $ids)
            ->when($request->document, fn ($q, $d) => $q->where('subject_type', $d))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('activity-logs.purchase-request', ['pr' => $purchaseRequest, 'logs' => $logs]);
    }
}