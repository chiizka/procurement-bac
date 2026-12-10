<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium {{ $pr->status === \App\Enums\DocStatus::Created ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}" aria-label="PR {{ $pr->status->value }}" title="PR {{ $pr->status->value }}">
    PR
    @if ($pr->status === \App\Enums\DocStatus::Created)
        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="m4 10 4 4 8-8" stroke-linecap="round" stroke-linejoin="round" /></svg>
    @else
        Draft
    @endif
</span>
@if (! $pr->is_group && $lots->isEmpty())
    @include('purchase-requests._progress', ['rfqs' => $pr->rfqs])
@endif
