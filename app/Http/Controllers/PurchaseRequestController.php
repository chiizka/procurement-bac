<?php

namespace App\Http\Controllers;

use App\Enums\DocStatus;
use App\Enums\LineType;
use App\Enums\Role;
use App\Http\Requests\StorePurchaseRequestRequest;
use App\Models\PurchaseRequest;
use App\Support\DocumentAudit;
use App\Support\DocumentItems;
use App\Support\DocumentNavigation;
use App\Support\PrChanges;
use App\Support\PurchaseRequestActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PurchaseRequestController extends Controller
{
    private const HEADER_FIELDS = [
        // pr_no is only sent by BAC/Admin (the request class drops it for end users)
        'pr_no', 'title', 'pr_date', 'entity_name', 'fund_cluster', 'office_section',
        'responsibility_center_code', 'purpose', 'end_user',
        'requested_by', 'approved_by', 'requested_by_position', 'certified_funds_available', 'certified_funds_available_position', 'approved_by_position',
        'requested_by_signed_at', 'certified_funds_available_signed_at', 'approved_by_signed_at',
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $isEndUser = $user->isEndUser();
        $reviewCount = $isEndUser ? 0 : PurchaseRequest::awaitingReview()->count();
        $search = trim($request->string('q')->substr(0, 100)->toString());

        $purchaseRequests = PurchaseRequest::query()
            ->when(! $isEndUser, fn ($query) => $query->with([
                'rfqs.items',
                'rfqs.twgReport.abstractOfQuotation.purchaseOrder',
                'rfqs.twgReport.abstractOfQuotation.jobOrder',
            ]))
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

        return view('purchase-requests.index', compact(
            'purchaseRequests', 'search', 'list', 'canViewLogs', 'latestUpdates', 'lotsByRequest', 'reviewCount'
        ));
    }

    public function review(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Bac, Role::Admin), 403);

        $purchaseRequests = PurchaseRequest::awaitingReview()
            ->with('creator:id,name')
            ->orderBy('submitted_at')   // oldest first
            ->orderBy('id')
            ->paginate(15);

        return view('purchase-requests.review', compact('purchaseRequests'));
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

        // Before/after view for BAC: what changed since BAC sent the PR back for editing.
        $changes = ($request->user()->hasRole(Role::Bac, Role::Admin) && $purchaseRequest->review_snapshot)
            ? PrChanges::diff($purchaseRequest->review_snapshot, $purchaseRequest)
            : null;

        $isFragment = $request->header('X-Purchase-Request-Overview') === 'fragment';
        $data = [
            'changes' => $changes,
            'pr' => $purchaseRequest,
            'list' => DocumentNavigation::listContext($request),
            'canViewLogs' => PurchaseRequestActivity::canView($request->user()),
            'overviewTitle' => ! $request->user()->isEndUser() && filled($purchaseRequest->pr_no)
                ? 'PR '.$purchaseRequest->pr_no
                : $purchaseRequest->label(),
            'isFragment' => $isFragment,
        ];

        if ($isFragment) {
            return response()->view('purchase-requests._overview', $data, 200, [
                'Cache-Control' => 'private, no-store',
            ]);
        }

        return view('purchase-requests.show', $data);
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
            return $this->overviewReturn($request, $purchaseRequest)->withErrors(['submit' => 'Add at least one item before submitting.']);
        }

        $this->transition($request, $purchaseRequest, [
            'status' => DocStatus::Submitted,
            'submitted_at' => now(),
            'reopen_note' => null,
        ]);

        return $this->overviewReturn($request, $purchaseRequest)->with('status', 'PR submitted to BAC.');
    }

    /** BAC: accept. The PR No. is assigned separately. */
    public function accept(Request $request, PurchaseRequest $purchaseRequest)
    {
        Gate::authorize('review', $purchaseRequest);
        abort_unless($purchaseRequest->status === DocStatus::Submitted, 403, 'Only a submitted PR can be accepted.');

        $this->transition($request, $purchaseRequest, [
            'status' => DocStatus::Created,
            'accepted_at' => now(),
            'accepted_by' => $request->user()->id,
            'reopen_note' => null,
            'reopened_from' => null,
            'review_snapshot' => null,   // the changes have been reviewed
        ]);

        return $this->overviewReturn($request, $purchaseRequest)->with('status', blank($purchaseRequest->pr_no)
            ? 'PR accepted. Click Edit to add a PR No. before making RFQs.'
            : 'PR accepted.');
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

        try {
            $data = $request->validate(['reopen_note' => ['nullable', 'string', 'max:2000']]);
        } catch (ValidationException $exception) {
            if ($request->boolean('from_documents')) {
                $exception->redirectTo($this->overviewReturn($request, $purchaseRequest)->getTargetUrl());
            }

            throw $exception;
        }

        $this->transition($request, $purchaseRequest, [
            'status' => DocStatus::Reopened,
            'reopen_note' => $data['reopen_note'] ?? null,
            'reopened_from' => $purchaseRequest->status->value,         // so Cancel can go back to it
            'review_snapshot' => PrChanges::snapshot($purchaseRequest), // the "before" for the changes view
        ]);

        return $this->overviewReturn($request, $purchaseRequest)->with('status', 'The end user can edit this PR again.');
    }

    /** BAC: take back "Allow editing". */
    public function cancelReopen(Request $request, PurchaseRequest $purchaseRequest)
    {
        Gate::authorize('review', $purchaseRequest);
        abort_unless($purchaseRequest->status === DocStatus::Reopened, 403, 'This PR is not open for editing.');

        $changed = $purchaseRequest->review_snapshot
            && PrChanges::diff($purchaseRequest->review_snapshot, $purchaseRequest)['any'];

        if ($changed) {
            // The end user already saved changes: send it back for review instead of dropping them silently.
            $this->transition($request, $purchaseRequest, [
                'status' => DocStatus::Submitted,
                'submitted_at' => now(),
                'reopen_note' => null,
            ]);

            return $this->overviewReturn($request, $purchaseRequest)->with('status', 'Editing closed. The end user had already made changes, so review them below.');
        }

        $this->transition($request, $purchaseRequest, [
            'status' => DocStatus::tryFrom((string) $purchaseRequest->reopened_from) ?? DocStatus::Created,
            'reopen_note' => null,
            'reopened_from' => null,
            'review_snapshot' => null,
        ]);

        return $this->overviewReturn($request, $purchaseRequest)->with('status', 'Editing cancelled. The PR is back to how it was.');
    }

    private function overviewReturn(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        if ($request->boolean('from_documents')) {
            return redirect()->route('purchase-requests.show', [
                'purchase_request' => $purchaseRequest,
                ...DocumentNavigation::listContext($request),
            ]);
        }

        return back();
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
