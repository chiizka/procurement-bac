<?php

namespace App\Http\Controllers;

use App\Enums\DocStatus;
use App\Enums\LineType;
use App\Enums\Role;
use App\Http\Requests\StorePurchaseRequestRequest;
use App\Models\PurchaseRequest;
use App\Support\DocumentNavigation;
use App\Support\PurchaseRequestActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PurchaseRequestController extends Controller
{
    private const HEADER_FIELDS = [
        'pr_date', 'entity_name', 'fund_cluster', 'office_section',
        'responsibility_center_code', 'purpose', 'end_user',
        'requested_by', 'approved_by', 'requested_by_position', 'certified_funds_available', 'certified_funds_available_position', 'approved_by_position',
        'requested_by_signed_at', 'certified_funds_available_signed_at', 'approved_by_signed_at',
    ];

    public function index(Request $request)
    {
        $search = trim($request->string('q')->substr(0, 100)->toString());
        $purchaseRequests = PurchaseRequest::with([
                'rfqs.items',
                'rfqs.twgReport.abstractOfQuotation.purchaseOrder',
                'rfqs.twgReport.abstractOfQuotation.jobOrder',
            ])->withCount(['items', 'rfqs'])
            ->withExists(['items as has_lots' => fn ($query) => $query->where('line_type', LineType::LotHeader->value)])
            ->whereNull('group_id') // grouped PRs are shown inside their group PR
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->where('pr_no', 'like', '%'.$search.'%')
                ->orWhere('purpose', 'like', '%'.$search.'%')
                ->orWhere('office_section', 'like', '%'.$search.'%')))
            ->latest('pr_date')->latest('id')->paginate(15)->appends(['q' => $search]);

        $lotsByRequest = $purchaseRequests->getCollection()
            ->where('has_lots', true)
            ->load(['items.sourceItem.purchaseRequest:id,pr_no'])
            ->mapWithKeys(fn (PurchaseRequest $pr) => [$pr->id => $pr->lots()]);

        $list = array_filter(['q' => $search, 'page' => $purchaseRequests->currentPage() > 1 ? $purchaseRequests->currentPage() : null], fn ($value) => $value !== '' && $value !== null);
        $request->session()->put('purchase_request_list', $list);

        $canViewLogs = PurchaseRequestActivity::canView($request->user());
        $latestUpdates = $canViewLogs ? PurchaseRequestActivity::latestForList($purchaseRequests->getCollection(), $lotsByRequest) : [];

        return view('purchase-requests.index', compact('purchaseRequests', 'search', 'list', 'canViewLogs', 'latestUpdates', 'lotsByRequest'));
    }

    public function create()
    {
        $this->authorizeWrite();

        return view('purchase-requests.create');
    }

    public function store(StorePurchaseRequestRequest $request)
    {
        $this->authorizeWrite();
        $pr = DB::transaction(function () use ($request) {
            $pr = PurchaseRequest::create(array_merge(
                $request->safe()->only(self::HEADER_FIELDS),
                [
                    'pr_no' => $request->input('pr_no'),
                    'status' => $request->input('action') === 'created'
                        ? DocStatus::Created : DocStatus::Draft,
                    'created_by' => $request->user()->id,
                ]
            ));

            $this->syncItems($pr, $request->input('items', []));

            return $pr;
        });

        return \App\Support\DocumentNavigation::redirect($pr)
            ->with('status', $pr->status === DocStatus::Created ? 'PR created.' : 'PR saved as draft.');
    }

    public function show(Request $request, PurchaseRequest $purchaseRequest)
    {
        $purchaseRequest->load([
            'items.sourceItem.purchaseRequest:id,pr_no',
            'rfqs.items',
            'rfqs.twgReport.abstractOfQuotation.purchaseOrder',
            'rfqs.twgReport.abstractOfQuotation.jobOrder',
            'group',    // the group PR this PR belongs to (if any)
            'members',  // the PRs inside this PR (if it is a group PR)
            'rfqs' => fn ($q) => $q->withCount([
                'items as item_count' => fn ($i) => $i->where('line_type', 'item'),
            ]),
        ]);

        return view('purchase-requests.show', [
            'pr' => $purchaseRequest,
            'list' => DocumentNavigation::listContext($request),
            'canViewLogs' => PurchaseRequestActivity::canView($request->user()),
        ]);
    }

    public function printPreview(PurchaseRequest $purchaseRequest)
    {
        return view('purchase-requests.printPR', ['pr' => $purchaseRequest->load('items')]);
    }

    public function edit(PurchaseRequest $purchaseRequest)
    {
        $this->authorizeWrite();
        $this->ensureEditable($purchaseRequest);
        $purchaseRequest->load('items');

        return view('purchase-requests.edit', ['pr' => $purchaseRequest]);
    }

    public function update(StorePurchaseRequestRequest $request, PurchaseRequest $purchaseRequest)
    {
        $this->authorizeWrite();
        $this->ensureEditable($purchaseRequest);

        $log = DB::transaction(function () use ($request, $purchaseRequest) {
            $before = \App\Support\DocumentAudit::snapshot($purchaseRequest);
            $locked = $purchaseRequest->status === DocStatus::Created;

            $data = $request->safe()->only(self::HEADER_FIELDS);
            $data['updated_by'] = $request->user()->id;
            $data['status'] = ($locked || $request->input('action') === 'created')
                ? DocStatus::Created : DocStatus::Draft;

            // The PR number is locked once the PR is Created.
            if (! $locked) {
                $data['pr_no'] = $request->input('pr_no');
            }

            $purchaseRequest->update($data);
            $this->syncItems($purchaseRequest, $request->input('items', []));
            return \App\Support\DocumentAudit::record($purchaseRequest, $before, $request->user());
        });

        return \App\Support\DocumentNavigation::redirect($purchaseRequest)
            ->with('status', 'PR updated.')->with('document_edit_log_id', $log?->id);
    }

    public function destroy(PurchaseRequest $purchaseRequest)
    {
        $this->authorizeWrite();
        abort_unless($purchaseRequest->status === DocStatus::Draft, 403, 'Only drafts can be deleted.');

        $purchaseRequest->delete(); // soft delete

        return redirect()->route('purchase-requests.index')->with('status', 'Draft deleted.');
    }

    private function authorizeWrite(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        abort_unless($user?->hasRole(Role::Bac, Role::Admin), 403);
    }

    /**
     * A PR that was grouped is locked (its items were copied into the group PR),
     * while the group PR is edited directly. Item IDs survive ordinary edits.
     */
    private function ensureEditable(PurchaseRequest $pr): void
    {
        abort_if($pr->group_id !== null, 403, 'This PR is in a group PR and is locked.');
    }

    private function syncItems(PurchaseRequest $pr, array $rows): void
    {
        \App\Support\DocumentItems::sync($pr, $rows);
    }
}
