<x-app-layout>
    @php($canEditOrder = auth()->user()->hasRole(\App\Enums\Role::Procurement, \App\Enums\Role::Admin))
    <x-slot name="header"><div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3"><h2 class="text-xl font-semibold text-gray-800">Job Order {{ $jo->jo_no }}</h2><x-status-chip :status="$jo->status->value" /></div>
        <a href="{{ route('purchase-requests.show', $jo->abstractOfQuotation->twgReport->rfq->purchase_request_id) }}" class="text-sm text-gray-600 hover:underline">Back to PR overview</a>
    </div></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))<div role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</div>@endif
        <div class="flex flex-wrap items-center gap-3">
            <x-document-action :href="route('job-orders.print', $jo)" preview label="Preview Job Order">Preview</x-document-action>
            @if ($canEditOrder)
                <x-document-action :href="route('job-orders.edit', $jo)">{{ $jo->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
                @if ($jo->status === \App\Enums\DocStatus::Draft && auth()->user()->hasRole(\App\Enums\Role::Procurement))<form method="POST" action="{{ route('job-orders.destroy', $jo) }}" onsubmit="return confirm('Delete this Job Order draft?')">@csrf @method('DELETE')<button class="rounded-md border border-red-300 px-4 py-2 text-sm text-red-700 hover:bg-red-50">Delete draft</button></form>@endif
            @else
                <span class="text-sm text-gray-500">Read-only</span>
            @endif
        </div>
        <div class="overflow-x-auto rounded-lg bg-white p-4 shadow-sm">@include('job-orders._paper')</div>
        <x-order-signing-times :order="$jo" approver="Approved by" />
        <x-document-edit-logs :document="$jo" />
    </div></div>
</x-app-layout>
