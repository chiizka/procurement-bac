<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-2xl font-bold text-gray-900">Dashboard</h2>
            <a href="{{ route('purchase-requests.index') }}" class="inline-flex rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">Open purchase requests</a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-6 py-8 sm:px-10">
        <section aria-labelledby="summary-title">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h3 id="summary-title" class="text-xl font-bold text-gray-900">{{ $allTime ? 'All-time' : $summaryMonth->format('F Y') }} summary</h3>
                <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                    @if ($selected !== false)
                        <input type="hidden" name="stage" value="{{ $stages[$selected] }}">
                    @endif
                    <label for="summary-month" class="text-sm font-medium text-gray-700">Month</label>
                    <input type="month" id="summary-month" name="month" value="{{ $allTime ? '' : $summaryMonth->format('Y-m') }}"
                           max="{{ $currentPeriod }}" placeholder="YYYY-MM" pattern="[0-9]{4}-(0[1-9]|1[0-2])" required
                           onchange="if (this.validity.valid) this.form.requestSubmit()">
                    <a href="{{ route('dashboard', ['month' => 'all'] + ($selected === false ? [] : ['stage' => $stages[$selected]])) }}"
                       @if ($allTime) aria-current="true" @endif
                       class="inline-flex min-h-11 items-center rounded-lg border px-4 py-2 text-sm font-medium shadow-sm {{ $allTime ? 'border-indigo-200 bg-indigo-50 text-indigo-700' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">All time</a>
                </form>
            </div>
            <dl class="grid gap-6 sm:grid-cols-3">
                @foreach (['PRs created' => number_format($totalPrs), 'Lots awaiting action' => number_format($queueSize), 'Total requested value' => '₱'.number_format($requestedValue, 2)] as $label => $value)
                    <div class="min-w-0 rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200">
                        <dt class="text-sm font-medium text-gray-700">{{ $label }}</dt>
                        <dd class="mt-2 break-words text-3xl font-bold tabular-nums text-gray-900">{{ $value }}</dd>
                        @if ($label === 'Lots awaiting action' && ! $allTime)
                            <dd class="mt-1 text-sm text-gray-500">By preceding document date</dd>
                        @endif
                    </div>
                @endforeach
            </dl>
        </section>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="min-w-0 rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200 lg:col-span-2" aria-labelledby="workflow-chart-title">
                <h3 id="workflow-chart-title" class="text-xl font-bold text-gray-900">Where lots are waiting</h3>
                <p class="mt-1 text-sm text-gray-500">All months · Select a stage to filter the worklist.</p>
                <ul class="mt-5 space-y-2">
                    @foreach ($stages as $stage => $label)
                        @php($count = $counts->get($stage, 0))
                        <li>
                            <a href="{{ route('dashboard', $monthFilter + ['stage' => $label]).'#worklist' }}" @if ($selected === $stage) aria-current="true" @endif
                               class="grid grid-cols-[4.5rem_minmax(0,1fr)_auto] items-center gap-3 rounded-lg px-2 py-2.5 text-sm font-medium text-gray-900 hover:bg-indigo-50 focus-visible:ring-2 focus-visible:ring-indigo-500 {{ $selected === $stage ? 'bg-indigo-50' : '' }}">
                                <span>{{ $label }}</span>
                                <span aria-hidden="true" class="h-2.5 rounded-full bg-gray-100"><span class="block h-full rounded-full bg-indigo-600" style="width: {{ 100 * $count / max(1, $counts->max()) }}%"></span></span>
                                <span class="tabular-nums">{{ $count }}<span class="sr-only"> lots</span></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section class="min-w-0 rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200" aria-labelledby="trend-chart-title">
                <h3 id="trend-chart-title" class="text-xl font-bold text-gray-900">PRs created</h3>
                <p class="mt-1 text-sm text-gray-500">Last six months</p>
                <ul class="mt-5 grid grid-cols-6 gap-1 text-center text-xs text-gray-600 sm:gap-2">
                    @foreach ($months as $month)
                        <li class="min-w-0" title="{{ $month['period'] }}">
                            <span class="font-semibold tabular-nums text-gray-900">{{ $month['count'] }}<span class="sr-only"> purchase requests in {{ $month['period'] }}</span></span>
                            <span aria-hidden="true" class="mt-1 flex h-24 items-end justify-center border-b border-gray-200">
                                <span class="w-full max-w-6 rounded-t bg-indigo-600" style="height: {{ 100 * $month['count'] / max(1, $months->max('count')) }}%"></span>
                            </span>
                            <span aria-hidden="true" class="mt-2 block">{{ $month['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <section id="worklist" class="scroll-mt-6 rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200 sm:p-10" aria-labelledby="worklist-title">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <div>
                    <h3 id="worklist-title" class="text-xl font-bold text-gray-900">{{ $selected === false ? 'Lots awaiting action' : 'Awaiting '.$stages[$selected] }}</h3>
                    <p class="mt-1 text-sm text-gray-500">{{ $worklistSize }} {{ Str::plural('lot', $worklistSize) }} across all months · Oldest first by preceding document date</p>
                </div>
                @if ($selected !== false)<a href="{{ route('dashboard', $monthFilter).'#worklist' }}" class="text-sm font-medium text-indigo-600 hover:underline">Clear stage filter</a>@endif
            </div>
            <ul class="mt-4 divide-y divide-gray-200">
                @forelse ($worklist as $entry)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                        <div class="min-w-0 text-sm">
                            <a href="{{ $entry['url'] }}" class="break-words font-semibold text-indigo-600 hover:underline">PR {{ $entry['pr'] }} <span class="text-gray-900">· {{ $entry['lot'] }}</span></a>
                            <p class="mt-1 text-gray-600">Awaiting {{ $stages[$entry['stage']] }} @if ($entry['date']) · Previous document added {{ $entry['date']->copy()->timezone($summaryMonth->timezone)->format('M j, Y') }} @endif</p>
                        </div>
                        @if ($entry['action'])
                            <x-document-action :href="$entry['action'][1]" primary>{{ $entry['action'][0] }}</x-document-action>
                        @else
                            <x-document-action :href="$entry['url']">Open lot documents</x-document-action>
                        @endif
                    </li>
                @empty
                    <li class="py-4 text-sm text-gray-500">No lots are waiting {{ $selected === false ? 'for documents' : 'at this stage' }}.</li>
                @endforelse
            </ul>
            @if ($worklist->hasPages())<div class="mt-4">{{ $worklist->links() }}</div>@endif
        </section>

        <details class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200">
            <summary class="cursor-pointer font-semibold text-gray-900 focus-visible:ring-2 focus-visible:ring-indigo-500">Document workflow guide</summary>
            <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm text-gray-700 marker:font-semibold marker:text-indigo-600">
                <li>Purchase Request</li><li>Request for Quotation</li><li>TWG Evaluation Report</li><li>Abstract of Quotations</li><li>Purchase Order or Job Order</li>
            </ol>
        </details>
    </div>
</x-app-layout>
