<?php

namespace App\Http\Controllers;

use App\Enums\DocStatus;
use App\Enums\Role;
use App\Models\AbstractOfQuotation;
use App\Models\JobOrder;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\TwgSupplier;
use App\Support\PoOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JobOrderController extends Controller
{
    public function create(Request $request, AbstractOfQuotation $abstract)
    {
        $this->authorizeWrite($request);
        $this->ensureAwarded($abstract);
        if ($abstract->jobOrder) {
            return \App\Support\DocumentNavigation::redirect($abstract->jobOrder);
        }

        return view('job-orders.create', ['jo' => null] + $this->formContext($abstract));
    }

    public function store(Request $request, AbstractOfQuotation $abstract)
    {
        $this->authorizeWrite($request);
        $jo = DB::transaction(function () use ($request, $abstract) {
            $locked = AbstractOfQuotation::lockForUpdate()->findOrFail($abstract->id);
            $this->ensureAwarded($locked);
            if ($existing = $locked->jobOrder) {
                return $existing;
            }
            [$data, $built] = $this->validated($request, $locked);
            $data['status'] = $request->input('action') === 'created' ? DocStatus::Created : DocStatus::Draft;
            $data['created_by'] = $request->user()->id;
            $jo = $locked->jobOrder()->create($data);
            $jo->items()->createMany($this->itemRows($built['lines']));

            return $jo;
        });

        return \App\Support\DocumentNavigation::redirect($jo)->with('status', 'Job Order saved.');
    }

    public function show(Request $request, JobOrder $jobOrder)
    {
        $this->authorizeView($request, $jobOrder);

        return view('job-orders.show', ['jo' => $jobOrder->load('items', 'abstractOfQuotation.twgReport.rfq')]);
    }

    public function printPreview(Request $request, JobOrder $jobOrder)
    {
        $this->authorizeView($request, $jobOrder);

        return view('job-orders.print', ['jo' => $jobOrder->load('items', 'abstractOfQuotation.twgReport.rfq')]);
    }

    public function edit(Request $request, JobOrder $jobOrder)
    {
        $this->authorizeWrite($request, true);
        $jobOrder->load('items');

        return view('job-orders.edit', ['jo' => $jobOrder] + $this->formContext($jobOrder->abstractOfQuotation));
    }

    public function update(Request $request, JobOrder $jobOrder)
    {
        $this->authorizeWrite($request, true);
        $log = DB::transaction(function () use ($request, $jobOrder) {
            $locked = JobOrder::lockForUpdate()->findOrFail($jobOrder->id);
            $before = \App\Support\DocumentAudit::snapshot($locked);
            [$data, $built] = $this->validated($request, $locked->abstractOfQuotation, $locked);
            if ($locked->status === DocStatus::Created) {
                unset($data['jo_no']);
            }
            $data['status'] = $locked->status === DocStatus::Created || $request->input('action') === 'created'
                ? DocStatus::Created : DocStatus::Draft;
            $data['updated_by'] = $request->user()->id;
            $locked->update($data);
            $locked->items()->delete();
            $locked->items()->createMany($this->itemRows($built['lines']));
            return \App\Support\DocumentAudit::record($locked, $before, $request->user());
        });

        return \App\Support\DocumentNavigation::redirect($jobOrder)->with('status', 'Job Order updated.')->with('document_edit_log_id', $log?->id);
    }

    public function destroy(Request $request, JobOrder $jobOrder)
    {
        $this->authorizeWrite($request);
        $pr = $jobOrder->abstractOfQuotation->twgReport->rfq->purchase_request_id;
        DB::transaction(function () use ($jobOrder) {
            $locked = JobOrder::lockForUpdate()->findOrFail($jobOrder->id);
            abort_unless($locked->status === DocStatus::Draft, 403, 'Only drafts can be deleted.');
            $locked->delete();
        });

        return \App\Support\DocumentNavigation::redirect($jobOrder)->with('status', 'Job Order draft deleted.');
    }

    /** Only procurement writes JOs. BAC and Admin are read-only. */
    private function authorizeWrite(Request $request, bool $editing = false): void
    {
        abort_unless($request->user()?->hasRole(Role::Procurement) || ($editing && $request->user()?->hasRole(Role::Admin)), 403);
    }

    /** Drafts are private to procurement (and Admin). Everyone else sees a JO once it is Created. */
    private function authorizeView(Request $request, JobOrder $jo): void
    {
        abort_unless($jo->isViewableBy($request->user()), 403);
    }

    private function ensureAwarded(AbstractOfQuotation $abstract): void
    {
        abort_unless(
            $abstract->status === DocStatus::Created && $abstract->recommendation === 'award',
            403,
            'The Abstract must be Created with a recommendation to award before a Job Order can be made.'
        );
        abort_if($abstract->purchaseOrder()->exists(), 403, 'This Abstract already has a Purchase Order. A lot gets a PO or a JO, not both.');
    }

    /** Everything the form needs: supplier choices, their priced lines, and master-list details. */
    private function formContext(AbstractOfQuotation $abstract): array
    {
        $abstract->load(['twgReport.rfq.purchaseRequest', 'twgReport.rfq.items', 'twgReport.suppliers.quotes']);
        $twg = $abstract->twgReport;
        $rfqItems = $twg->rfq->items;

        $master = Supplier::all()->keyBy(fn (Supplier $s) => mb_strtolower(trim($s->name)));
        $suppliers = [];
        foreach ($twg->suppliers as $supplier) {
            $match = $master->get(mb_strtolower(trim($supplier->name)));
            $built = PurchaseOrder::buildLines($supplier, $rfqItems);
            $suppliers[$supplier->id] = [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'quoted' => $supplier->quotes->isNotEmpty(),
                'address' => $match?->address,
                'tin' => $match?->tin,
                'contact_no' => $match?->contact_no,
                'lines' => $built['lines'],
                'total' => $built['total'],
            ];
        }

        // Default the awarded supplier to rank 1 in the Abstract, else the first supplier that quoted.
        $default = $twg->suppliers->first(fn ($s) => (int) (($abstract->evaluations ?? [])[$s->id]['rank'] ?? 0) === 1)
            ?? $twg->suppliers->first(fn ($s) => $s->quotes->isNotEmpty());

        return [
            'abstract' => $abstract,
            'twg' => $twg,
            'suppliers' => $suppliers,
            'defaultSupplierId' => $default?->id,
        ];
    }

    /** @return array{0: array<string, mixed>, 1: array{lines: list<array<string, mixed>>, total: float}, 2: TwgSupplier} */
    private function validated(Request $request, AbstractOfQuotation $abstract, ?JobOrder $jo = null): array
    {
        $creating = $request->input('action') === 'created' || $jo?->status === DocStatus::Created;
        $abstract->loadMissing(['twgReport.rfq.items', 'twgReport.suppliers.quotes']);
        $twg = $abstract->twgReport;
        $needed = $creating ? 'required' : 'nullable';

        $data = $request->validate([
            'action' => ['required', Rule::in(['draft', 'created'])],
            'jo_no' => $jo?->status === DocStatus::Created
                ? ['exclude']
                : ['required', 'string', 'max:50', Rule::unique('job_orders', 'jo_no')->ignore($jo?->id)],
            'jo_date' => ['required', 'date'],
            'account_of' => ['nullable', 'string', 'max:255'],
            'twg_supplier_id' => ['required', Rule::in($twg->suppliers->pluck('id')->all())],
            'supplier_name' => ['required', 'string', 'max:255'],
            'supplier_address' => [$needed, 'string', 'max:255'],
            'supplier_tin' => ['nullable', 'string', 'max:50'],
            'supplier_contact_no' => ['nullable', 'string', 'max:100'],
            'delivery_period' => [$needed, 'string', 'max:100'],
            'place_of_delivery' => [$needed, Rule::in(PoOptions::places())],
            'deductions' => ['nullable', 'array', 'max:10'],
            'deductions.*.label' => ['nullable', 'string', 'max:100'],
            'deductions.*.rate' => ['nullable', 'string', 'max:20'],
            'deductions.*.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'approver_name' => ['nullable', 'string', 'max:255'],
            'approver_position' => ['nullable', 'string', 'max:255'],
            'accountant_name' => ['nullable', 'string', 'max:255'],
            'approver_signed_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'accountant_signed_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'supplier_signed_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ]);
        unset($data['action']);

        /** @var TwgSupplier $supplier */
        $supplier = $twg->suppliers->firstWhere('id', (int) $data['twg_supplier_id']);
        $built = PurchaseOrder::buildLines($supplier, $twg->rfq->items);
        if ($creating && $built['total'] <= 0) {
            throw ValidationException::withMessages([
                'twg_supplier_id' => 'This supplier has no quoted items in the TWG report, so there is nothing to order.',
            ]);
        }

        // Deductions are typed by hand. Rows with no amount are dropped.
        $deductions = collect($data['deductions'] ?? [])
            ->filter(fn ($row) => filled($row['amount'] ?? null))
            ->map(fn ($row) => [
                'label' => trim((string) ($row['label'] ?? '')),
                'rate' => trim((string) ($row['rate'] ?? '')),
                'amount' => number_format((float) $row['amount'], 2, '.', ''),
            ])->values()->all();
        $deductionsTotal = round(array_sum(array_map(fn ($row) => (float) $row['amount'], $deductions)), 2);
        if ($deductionsTotal > $built['total']) {
            throw ValidationException::withMessages([
                'deductions' => 'The deductions are more than the total amount of the order.',
            ]);
        }

        $data['deductions'] = $deductions;
        $data['total_amount'] = $built['total'];
        $data['deductions_total'] = $deductionsTotal;
        $data['grand_total'] = round($built['total'] - $deductionsTotal, 2);

        return [$data, $built, $supplier];
    }

    /** @param list<array<string, mixed>> $lines */
    private function itemRows(array $lines): array
    {
        return array_map(fn ($line, $i) => $line + ['sort_order' => $i + 1], $lines, array_keys($lines));
    }
}
