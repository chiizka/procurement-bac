<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\PurchaseRequest;
use App\Support\DocumentNavigation;
use App\Support\PurchaseRequestActivity;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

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
        abort_unless(PurchaseRequestActivity::canView($request->user()), 403);

        $list = DocumentNavigation::listContext($request);
        $type = $request->string('document')->toString();
        $type = isset(PurchaseRequestActivity::DOCUMENTS[$type]) ? $type : null;
        $events = PurchaseRequestActivity::eventsFor([$purchaseRequest->id], $type);
        $page = max(1, $request->integer('logs_page', 1));
        $logs = new LengthAwarePaginator(
            $events->forPage($page, 30),
            $events->count(),
            30,
            $page,
            ['path' => $request->url(), 'pageName' => 'logs_page', 'query' => $list + array_filter(['document' => $type])],
        );

        return view('activity-logs.purchase-request', [
            'pr' => $purchaseRequest, 'logs' => $logs, 'list' => $list, 'type' => $type,
            'showIp' => $request->user()->hasRole(Role::Bac, Role::Admin),
        ]);
    }
}
