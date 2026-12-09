@php
    $next = \App\Support\LotWorkflow::next($pr, $rfq, auth()->user());
    $abstract = $rfq->twgReport?->abstractOfQuotation;
    $order = $abstract?->purchaseOrder ?? $abstract?->jobOrder;
    $isJob = $order instanceof \App\Models\JobOrder;
    $orderType = $order ? ($isJob ? 'Job Order' : 'Purchase Order') : 'Purchase or Job Order';
    $orderRoute = $isJob ? 'job-orders' : 'purchase-orders';
    $orderNumber = $isJob ? $order?->jo_no : $order?->po_no;
    $orderTotal = $isJob ? $order?->grand_total : $order?->amount_due;
    $visible = $order?->isViewableBy(auth()->user());
    $canEditOrder = auth()->user()->hasRole(\App\Enums\Role::Procurement, \App\Enums\Role::Admin);
    $canCreateOrder = auth()->user()->hasRole(\App\Enums\Role::Procurement);
    $abstractCreated = $abstract?->status === \App\Enums\DocStatus::Created;
    $awarded = $abstractCreated && $abstract->recommendation === 'award';
@endphp
<section class="border-t border-gray-200 py-5" aria-labelledby="rfq-{{ $rfq->id }}">
    <h5 id="rfq-{{ $rfq->id }}" class="font-semibold text-gray-900">{{ $rfq->lot_label ?: 'RFQ '.$rfq->rfq_no }}</h5>
    @include('purchase-requests._lot-workflow')
    @if (session('status') && session('document_anchor') === 'rfq-'.$rfq->id)
        <x-document-save-status />
    @endif
    <div class="mt-4 divide-y divide-gray-100 sm:pl-4">
        <div class="flex flex-wrap items-center justify-between gap-4 py-3">
            <div>
                <div class="flex flex-wrap items-center gap-2"><span class="text-sm font-medium text-gray-900">Request for Quotation</span><x-status-chip :status="$rfq->status->value" />
                    @if ($pr->content_changed_at && $pr->content_changed_at->gt($rfq->updated_at))
                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">PR changed after this RFQ</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-gray-500">RFQ {{ $rfq->rfq_no }} &middot; PhP {{ number_format($rfq->total_amount, 2) }} &middot; {{ $rfq->item_count }} items</p>
            </div>
            <div class="pr-document-actions">
                <x-document-action :href="route('rfqs.print', $rfq)" preview :label="'Preview RFQ '.$rfq->rfq_no">Preview</x-document-action>
                @if ($canWrite)
                    <x-document-action :href="route('rfqs.edit', $rfq)" :primary="($next['stage'] ?? null) === 0">{{ $rfq->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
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
                        <x-document-action :href="route('twg-reports.edit', $rfq->twgReport)" :primary="($next['stage'] ?? null) === 1">{{ $rfq->twgReport->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
                    @else <span class="text-sm text-gray-500">Read-only</span>@endif
                @elseif ($canWrite && $rfq->status === \App\Enums\DocStatus::Created)
                    <x-document-action :href="route('rfqs.twg-reports.create', $rfq)" primary>Create TWG</x-document-action>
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
                        <x-document-action :href="route('abstracts.edit', $abstract)" :primary="($next['stage'] ?? null) === 2">{{ $abstract->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
                    @else <span class="text-sm text-gray-500">Read-only</span>@endif
                @elseif ($canWrite && $rfq->twgReport?->status === \App\Enums\DocStatus::Created)
                    <x-document-action :href="route('twg-reports.abstracts.create', $rfq->twgReport)" primary>Create Abstract</x-document-action>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 py-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-medium text-gray-900">{{ $orderType }}</span>
                    @if ($visible)
                        <x-status-chip :status="$order->status->value" />
                    @else
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">{{ $order ? 'In preparation' : ($abstractCreated && ! $awarded ? 'No award' : 'Not started') }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-gray-500">
                    @if ($visible)
                        {{ $orderNumber }} &middot; {{ $order->supplier_name }} &middot; PhP {{ number_format($orderTotal, 2) }}
                    @elseif ($order)
                        Available after Procurement creates the order.
                    @elseif ($abstractCreated && ! $awarded)
                        The Abstract does not recommend an award.
                    @elseif ($awarded)
                        {{ $canCreateOrder ? 'Select the order type to continue.' : 'Awaiting Procurement.' }}
                    @else
                        Available after the Abstract is created with an award.
                    @endif
                </p>
            </div>
            @if ($visible)
                <div class="pr-document-actions">
                    <x-document-action :href="route($orderRoute.'.print', $order)" preview :label="'Preview '.$orderType.' '.$orderNumber">Preview</x-document-action>
                    @if ($canEditOrder)
                        <x-document-action :href="route($orderRoute.'.edit', $order)" :primary="($next['stage'] ?? null) === 3">{{ $order->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
                    @else
                        <span class="text-sm text-gray-500">Read-only</span>
                    @endif
                </div>
            @elseif ($canCreateOrder && $awarded && ! $order)
                <details class="w-full sm:w-auto">
                    <summary class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:ring-2 focus-visible:ring-indigo-500">Choose order type</summary>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <x-document-action :href="route('abstracts.purchase-orders.create', $abstract)">Purchase Order</x-document-action>
                        <x-document-action :href="route('abstracts.job-orders.create', $abstract)">Job Order</x-document-action>
                    </div>
                </details>
            @endif
        </div>
    </div>
</section>
