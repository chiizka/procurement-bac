<section class="border-t border-gray-200 py-5" aria-labelledby="rfq-{{ $rfq->id }}">
    <h5 id="rfq-{{ $rfq->id }}" class="font-semibold text-gray-900">{{ $rfq->lot_label ?: 'RFQ '.$rfq->rfq_no }}</h5>
    @if (session('status') && session('document_anchor') === 'rfq-'.$rfq->id)
        <div role="status" class="mt-3 rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif
    <div class="mt-4 divide-y divide-gray-100 sm:pl-4">
        <div class="flex flex-wrap items-center justify-between gap-4 py-3">
            <div>
                <div class="flex flex-wrap items-center gap-2"><span class="text-sm font-medium text-gray-900">Request for Quotation</span><x-status-chip :status="$rfq->status->value" /></div>
                <p class="mt-1 text-sm text-gray-500">RFQ {{ $rfq->rfq_no }} &middot; PhP {{ number_format($rfq->total_amount, 2) }} &middot; {{ $rfq->item_count }} items</p>
            </div>
            <div class="pr-document-actions">
                <x-document-action :href="route('rfqs.print', $rfq)" preview :label="'Preview RFQ '.$rfq->rfq_no">Preview</x-document-action>
                @if ($canWrite)
                    <x-document-action :href="route('rfqs.edit', $rfq)">{{ $rfq->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
                @else
                    <span class="text-sm text-gray-500">Read-only</span>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4 py-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-medium text-gray-900">TWG Evaluation Report</span>
                    @if ($rfq->twgReport)<x-status-chip :status="$rfq->twgReport->status->value" />
                    @else <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">Not started</span>@endif
                </div>
                <p class="mt-1 text-sm text-gray-500">{{ $rfq->twgReport ? 'TWG '.$rfq->twgReport->twg_no : ($rfq->status === \App\Enums\DocStatus::Draft ? 'Create this RFQ before starting a TWG report.' : 'No TWG report yet.') }}</p>
            </div>
            <div class="pr-document-actions">
                @if ($rfq->twgReport)
                    <x-document-action :href="route('twg-reports.print', $rfq->twgReport)" preview :label="'Preview TWG '.$rfq->twgReport->twg_no">Preview</x-document-action>
                    @if ($canWrite)
                        <x-document-action :href="route('twg-reports.edit', $rfq->twgReport)">{{ $rfq->twgReport->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
                    @else <span class="text-sm text-gray-500">Read-only</span>@endif
                @elseif ($canWrite && $rfq->status === \App\Enums\DocStatus::Created)
                    <x-document-action :href="route('rfqs.twg-reports.create', $rfq)">Create TWG</x-document-action>
                @endif
            </div>
        </div>
        @php($abstract = $rfq->twgReport?->abstractOfQuotation)
        <div class="flex flex-wrap items-center justify-between gap-4 py-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-medium text-gray-900">Abstract of Quotations</span>
                    @if ($abstract)<x-status-chip :status="$abstract->status->value" />
                    @else <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">Not started</span>@endif
                </div>
                <p class="mt-1 text-sm text-gray-500">{{ $abstract ? 'Abstract '.$abstract->abstract_no : 'Available after the TWG report is Created.' }}</p>
            </div>
            <div class="pr-document-actions">
                @if ($abstract)
                    <x-document-action :href="route('abstracts.print', $abstract)" preview :label="'Preview Abstract '.$abstract->abstract_no">Preview</x-document-action>
                    @if ($canWrite)
                        <x-document-action :href="route('abstracts.edit', $abstract)">{{ $abstract->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
                    @else <span class="text-sm text-gray-500">Read-only</span>@endif
                @elseif ($canWrite && $rfq->twgReport?->status === \App\Enums\DocStatus::Created)
                    <x-document-action :href="route('twg-reports.abstracts.create', $rfq->twgReport)">Create Abstract</x-document-action>
                @endif
            </div>
        </div>
        {{-- Purchase Order: written by procurement only. Everyone else sees it once it is Created. --}}
        @php($po = $abstract?->purchaseOrder)
        @php($jo = $abstract?->jobOrder)
        @php($isProcurement = auth()->user()->hasRole(\App\Enums\Role::Procurement))
        @php($canEditOrder = auth()->user()->hasRole(\App\Enums\Role::Procurement, \App\Enums\Role::Admin))
        @php($poVisible = $po && $po->isViewableBy(auth()->user()))
        @php($awarded = $abstract && $abstract->status === \App\Enums\DocStatus::Created && $abstract->recommendation === 'award')
        <div class="flex flex-wrap items-center justify-between gap-4 py-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-medium text-gray-900">Purchase Order</span>
                    @if ($poVisible)<x-status-chip :status="$po->status->value" />
                    @else <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">{{ $po ? 'In preparation' : 'Not started' }}</span>@endif
                </div>
                <p class="mt-1 text-sm text-gray-500">
                    @if ($poVisible)PO {{ $po->po_no }} &middot; {{ $po->supplier_name }} &middot; PhP {{ number_format($po->amount_due, 2) }}
                    @elseif ($po)Not available until procurement creates it.
                    @elseif ($jo)Not used. This lot has a Job Order.
                    @elseif ($abstract && $abstract->status === \App\Enums\DocStatus::Created && $abstract->recommendation !== 'award')No PO. The Abstract does not recommend an award.
                    @else Available after the Abstract is Created with an award.@endif
                </p>
            </div>
            <div class="pr-document-actions">
                @if ($poVisible)
                    <x-document-action :href="route('purchase-orders.print', $po)" preview :label="'Preview PO '.$po->po_no">Preview</x-document-action>
                    @if ($canEditOrder)
                        <x-document-action :href="route('purchase-orders.edit', $po)">{{ $po->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
                    @else <span class="text-sm text-gray-500">Read-only</span>@endif
                @elseif ($isProcurement && $awarded && ! $po && ! $jo)
                    <x-document-action :href="route('abstracts.purchase-orders.create', $abstract)">Create PO</x-document-action>
                @endif
            </div>
        </div>
        {{-- Job Order: for work or services. A lot gets a PO or a JO, not both. Procurement writes it. --}}
        @php($joVisible = $jo && $jo->isViewableBy(auth()->user()))
        <div class="flex flex-wrap items-center justify-between gap-4 py-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-medium text-gray-900">Job Order</span>
                    @if ($joVisible)<x-status-chip :status="$jo->status->value" />
                    @else <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">{{ $jo ? 'In preparation' : 'Not started' }}</span>@endif
                </div>
                <p class="mt-1 text-sm text-gray-500">
                    @if ($joVisible)JO {{ $jo->jo_no }} &middot; {{ $jo->supplier_name }} &middot; PhP {{ number_format($jo->grand_total, 2) }}
                    @elseif ($jo)Not available until procurement creates it.
                    @elseif ($po)Not used. This lot has a Purchase Order.
                    @elseif ($abstract && $abstract->status === \App\Enums\DocStatus::Created && $abstract->recommendation !== 'award')No JO. The Abstract does not recommend an award.
                    @else Available after the Abstract is Created with an award.@endif
                </p>
            </div>
            <div class="pr-document-actions">
                @if ($joVisible)
                    <x-document-action :href="route('job-orders.print', $jo)" preview :label="'Preview JO '.$jo->jo_no">Preview</x-document-action>
                    @if ($canEditOrder)
                        <x-document-action :href="route('job-orders.edit', $jo)">{{ $jo->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
                    @else <span class="text-sm text-gray-500">Read-only</span>@endif
                @elseif ($isProcurement && $awarded && ! $po && ! $jo)
                    <x-document-action :href="route('abstracts.job-orders.create', $abstract)">Create JO</x-document-action>
                @endif
            </div>
        </div>
    </div>
</section>
