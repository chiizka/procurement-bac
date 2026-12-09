<?php

namespace App\Http\Controllers;

use App\Enums\DocStatus;
use App\Enums\LineType;
use App\Http\Requests\StorePurchaseRequestRequest;
use App\Models\PurchaseRequest;
use App\Support\DocumentNavigation;
use App\Support\PurchaseRequestActivity;
use App\Support\DocumentAudit;
use App\Support\DocumentItems;
use App\Support\DocumentNavigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PurchaseRequestController extends Controller
{
    private const HEADER_FIELDS = [
        'title', 'pr_date', 'entity_name', 'fund_cluster', 'office_section',
        'responsibility_center_code', 'purpose', 'end_user',
        'requested_by', 'approved_by', 'requested_by_position', 'certified_funds_available', 'certified_funds_available_position', 'approved_by_position',
        'requested_by_signed_at', 'certified_funds_available_signed_at', 'approved_by_signed_at',
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $isEndUser = $user->isEndUser();
        $search = trim($request->string('q')->substr(0, 100)->toString());

        $purchaseRequests = PurchaseRequest::query()
            ->when(! $isEndUser, fn ($query) => $query->with([
                'rfqs.items',
                'rfqs.twgReport.abstractOfQuotation.purchaseOrder',
                'rfqs.twgReport.abstractOfQuotation.jobOrder',
            ])
            ->withCount(['items', 'rfqs'])
            ->withExists(['items as has_lots' => fn ($query) => $query->where('line_type', LineType::LotHeader->value)])
            ->when(
                $isEndUser,
                fn ($query) => $query->where('created_by', $user->id),
                fn ($query) => $query->whereNull('group_id'),
            )
            ->when($search !== '', fn ($query) => $query->where(function ($matches) use ($search, $isEndUser) {
                $matches->where('purpose', 'like', '%'.$search.'%')
                    ->orWhere('office_section', 'like', '%'.$search.'%')
                    ->orWhere('title', 'like', '%'.$search.'%');

                if (! $isEndUser) {
                    $matches->orWhere('pr_no', 'like', '%'.$search.'%');
                }
            }))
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
        Gate::authorize('create', PurchaseRequest::class);

        return view('purchase-requests.create');
    }

    public function store(StorePurchaseRequestRequest $request)
    {
        // authorize() in the request already ran the 'create' policy
        $status = match ($request->input('action')) {
            'submit' => DocStatus::Submitted,
            'created' => DocStatus::Created,
            default => DocStatus::Draft,
        };

        $pr = DB::transaction(function () use ($request, $status) {
            $pr = PurchaseRequest::create(array_merge(
                $request->safe()->only(self::HEADER_FIELDS),
                [
                    'status' => $status,
                    'submitted_at' => $status === DocStatus::Submitted ? now() : null,
                    'accepted_at' => $status === DocStatus::Created ? now() : null,
                    'accepted_by' => $status === DocStatus::Created ? $request->user()->id : null,
                    'content_changed_at' => now(),
                    'created_by' => $request->user()->id,
                ]
            ));

            $this->syncItems($pr, $request->input('items', []));

            return $pr;
        });

        return DocumentNavigation::redirect($pr)->with('status', match ($status) {
            DocStatus::Submitted => 'PR submitted to BAC.',
            DocStatus::Created => 'PR created.',
            default => 'PR saved as draft.',
        });
    }

    public function show(Request $request, PurchaseRequest $purchaseRequest)
    {
        Gate::authorize('view', $purchaseRequest);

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
        Gate::authorize('view', $purchaseRequest);

        return view('purchase-requests.printPR', ['pr' => $purchaseRequest->load('items')]);
    }

    public function edit(PurchaseRequest $purchaseRequest)
    {
        Gate::authorize('update', $purchaseRequest);
        $purchaseRequest->load('items');

        return view('purchase-requests.edit', ['pr' => $purchaseRequest]);
    }

    public function update(StorePurchaseRequestRequest $request, PurchaseRequest $purchaseRequest)
    {
        // authorize() in the request already ran the 'update' policy
        $user = $request->user();
        $action = $request->input('action');

        $log = DB::transaction(function () use ($request, $purchaseRequest, $user, $action) {
            $before = DocumentAudit::snapshot($purchaseRequest);

            $data = $request->safe()->only(self::HEADER_FIELDS);
            $data['updated_by'] = $user->id;
            $data['content_changed_at'] = now();

            if ($user->isEndUser()) {
                if ($action === 'submit') {
                    $data['status'] = DocStatus::Submitted;
                    $data['submitted_at'] = now();
                    $data['reopen_note'] = null;
                }
                // 'draft' keeps the current status (Draft or Reopened)
            } elseif ($action === 'created' && $purchaseRequest->status === DocStatus::Draft) {
                // BAC creating a PR directly from a draft
                $data['status'] = DocStatus::Created;
                $data['accepted_at'] = now();
                $data['accepted_by'] = $user->id;
            }
            // BAC saving a submitted / reopened / created PR keeps its status

            $purchaseRequest->update($data);
            $this->syncItems($purchaseRequest, $request->input('items', []));

            return DocumentAudit::record($purchaseRequest, $before, $user);
        });

        return DocumentNavigation::redirect($purchaseRequest)
            ->with('status', $action === 'submit' ? 'PR submitted to BAC.' : 'PR updated.')
            ->with('document_edit_log_id', $log?->id);
    }

    public function destroy(PurchaseRequest $purchaseRequest)
    {
        Gate::authorize('delete', $purchaseRequest);

        $purchaseRequest->delete(); // soft delete

        return redirect()->route('purchase-requests.index')->with('status', 'Draft deleted.');
    }

    /** End user: send the PR to BAC. */
    public function submit(Request $request, PurchaseRequest $purchaseRequest)
    {
        Gate::authorize('submit', $purchaseRequest);

        if ($purchaseRequest->items()->where('line_type', LineType::Item->value)->doesntExist()) {
            return back()->withErrors(['submit' => 'Add at least one item before submitting.']);
        }

        $this->transition($request, $purchaseRequest, [
            'status' => DocStatus::Submitted,
            'submitted_at' => now(),
            'reopen_note' => null,
        ]);

        return back()->with('status', 'PR submitted to BAC.');
    }

    /** BAC: accept. The PR No. is assigned separately. */
    public function accept(Request $request, PurchaseRequest $purchaseRequest)
    {
        Gate::authorize('review', $purchaseRequest);
        abort_unless(
            in_array($purchaseRequest->status, [DocStatus::Submitted, DocStatus::Reopened], true),
            403,
            'Only a submitted or reopened PR can be accepted.'
        );

        $this->transition($request, $purchaseRequest, [
            'status' => DocStatus::Created,
            'accepted_at' => now(),
            'accepted_by' => $request->user()->id,
            'reopen_note' => null,
        ]);

        return back()->with('status', 'PR accepted. Assign a PR No. before making RFQs.');
    }

    /** BAC: give edit access back to the end user. */
    public function reopen(Request $request, PurchaseRequest $purchaseRequest)
    {
        Gate::authorize('review', $purchaseRequest);
        abort_if($purchaseRequest->is_group, 403, 'Group PRs cannot be reopened.');
        abort_unless(
            in_array($purchaseRequest->status, [DocStatus::Submitted, DocStatus::Created], true),
            403,
            'This PR cannot be reopened.'
        );

        $data = $request->validate(['reopen_note' => ['nullable', 'string', 'max:2000']]);

        $this->transition($request, $purchaseRequest, [
            'status' => DocStatus::Reopened,
            'reopen_note' => $data['reopen_note'] ?? null,
        ]);

        return back()->with('status', 'The end user can edit this PR again.');
    }

    /** BAC: assign or change the PR No. (never locked). */
    public function updateNumber(Request $request, PurchaseRequest $purchaseRequest)
    {
        Gate::authorize('review', $purchaseRequest);

        $data = $request->validate([
            'pr_no' => ['required', 'string', 'max:50',
                Rule::unique('purchase_requests', 'pr_no')->ignore($purchaseRequest->id)],
        ]);

        $this->transition($request, $purchaseRequest, ['pr_no' => $data['pr_no']]);

        return back()->with('status', 'PR No. saved.');
    }

    /** Apply a state change and write it to the audit log. */
    private function transition(Request $request, PurchaseRequest $pr, array $changes): void
    {
        DB::transaction(function () use ($request, $pr, $changes) {
            $before = DocumentAudit::snapshot($pr);
            $pr->update($changes + ['updated_by' => $request->user()->id]);
            DocumentAudit::record($pr, $before, $request->user());
        });
    }

    private function syncItems(PurchaseRequest $pr, array $rows): void
    {
        DocumentItems::sync($pr, $rows);
    }
}