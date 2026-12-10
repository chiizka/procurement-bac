<ul class="divide-y divide-gray-200 rounded-2xl bg-white shadow-sm ring-1 ring-gray-200 lg:hidden" aria-label="Purchase requests">
    @foreach ($purchaseRequests as $pr)
        @php($lots = $lotsByRequest->get($pr->id, collect()))
        <li class="p-5 sm:p-8">
            <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm font-semibold text-gray-900">
                <span class="break-all">
                    @if ($isEndUser)
                        {{ $pr->label() }}
                    @else
                        {{ $pr->pr_no ?: 'No PR No. yet' }}
                        @if ($pr->is_group)<span class="text-xs text-indigo-700">Group</span>@endif
                        @if (filled($pr->title))
                            <span class="block text-xs font-normal text-gray-500">{{ $pr->title }}</span>
                        @endif
                    @endif
                </span>
                <span class="tabular-nums">PhP {{ number_format($pr->total_amount, 2) }}</span>
            </div>
            <p class="mt-1 text-sm text-gray-500">PR date {{ $pr->pr_date->format('M d, Y') }} &middot; {{ $pr->office_section }}</p>
            <p class="mt-2 break-words text-sm text-gray-700">{{ \Illuminate\Support\Str::limit($pr->purpose, 60) }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @if ($isEndUser)
                    <x-status-chip :status="$pr->status->value" :label="$pr->status === \App\Enums\DocStatus::Created ? 'Accepted' : null" />
                @else
                    @include('purchase-requests._request-status')
                @endif
            </div>
            @if ($canViewLogs && $lots->isEmpty())
                <div class="mt-3">
                    <p class="text-xs font-semibold text-gray-600">Latest updates</p>
                    @include('purchase-requests._latest-update', ['event' => $latestUpdates[$pr->id]['request']])
                </div>
            @endif
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ \App\Support\DocumentNavigation::url($pr, $list) }}" class="inline-flex min-h-11 items-center rounded-lg bg-indigo-50 px-4 text-sm font-semibold text-indigo-700 hover:bg-indigo-100" @unless ($isEndUser) data-pr-documents aria-haspopup="dialog" @endunless>{{ $isEndUser ? 'View' : 'Documents' }}<span class="sr-only"> {{ $isEndUser ? $pr->label() : 'PR '.$pr->pr_no }}</span></a>
                @can('update', $pr)
                    <a href="{{ route('purchase-requests.edit', $pr) }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50">Edit<span class="sr-only"> {{ $isEndUser ? $pr->label() : 'PR '.$pr->pr_no }}</span></a>
                @endcan
                @if ($canViewLogs)
                    <a href="{{ \App\Support\DocumentNavigation::logsUrl($pr, $list) }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50">View logs<span class="sr-only"> for PR {{ $pr->pr_no }}</span></a>
                @endif
            </div>
            @if (! $isEndUser && $lots->isNotEmpty())
                <ul class="mt-4 space-y-3">
                    @foreach ($lots as $lot)
                        @php($lotRfqs = \App\Support\LotWorkflow::rfqsForLot($pr, $lot))
                        <li class="rounded-lg bg-gray-50 p-3 text-sm">
                            <div class="flex flex-wrap justify-between gap-2 font-medium text-gray-900">
                                <span>{{ $lot['name'] }}</span>
                                <span class="tabular-nums">PhP {{ number_format($lot['total'], 2) }}</span>
                            </div>
                            @foreach ($lotRfqs as $lotRfq)
                                <a href="{{ \App\Support\DocumentNavigation::url($lotRfq, $list) }}" class="block py-2 text-indigo-600 hover:underline">RFQ {{ $lotRfq->rfq_no }}</a>
                            @endforeach
                            <div class="mt-2 flex flex-wrap gap-2">
                                @include('purchase-requests._progress', ['rfqs' => $lotRfqs])
                            </div>
                            @if ($canViewLogs)
                                <div class="mt-3">
                                    <p class="text-xs font-semibold text-gray-600">Latest updates</p>
                                    @include('purchase-requests._latest-update', ['event' => $latestUpdates[$pr->id]['lots'][$lot['item_ids'][0]] ?? null])
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </li>
    @endforeach
</ul>
