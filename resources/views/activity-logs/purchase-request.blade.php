<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-2xl font-bold leading-tight text-gray-900">Logs &mdash; PR {{ $pr->pr_no }}</h2>
            <a href="{{ route('purchase-requests.index', $list) }}" class="text-sm text-gray-600 hover:underline">Back to list</a>
        </div>
    </x-slot>

    @php
        $displayValue = fn ($value) => match (true) {
            $value === null, $value === '', $value === [] => '—',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            is_bool($value) => $value ? 'Yes' : 'No',
            default => $value,
        };
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-4 px-6 sm:px-10">
            <form method="GET" class="flex flex-wrap items-center gap-3">
                @foreach ($list as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <label for="document" class="text-sm font-medium text-gray-700">Document</label>
                <select id="document" name="document" onchange="this.form.submit()"
                        class="rounded-lg border-gray-300 text-sm shadow-sm">
                    <option value="">All documents</option>
                    @foreach (\App\Support\PurchaseRequestActivity::DOCUMENTS as $class => $label)
                        <option value="{{ $class }}" @selected($type === $class)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="text-sm font-medium text-indigo-600">Apply filter</button></noscript>
            </form>

            <ol class="divide-y divide-gray-200 rounded-2xl bg-white shadow-sm ring-1 ring-gray-200" aria-label="Activity">
                @forelse ($logs as $log)
                    <li class="p-5 sm:px-8">
                        <div class="flex flex-wrap justify-between gap-x-6 gap-y-2">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-semibold text-gray-900">{{ $log['label'] ?: $log['document'] }} {{ strtolower($log['action']) }}</p>
                                <p class="break-words text-sm text-gray-700">{{ $log['actor'] ?: 'Unknown user' }}</p>
                            </div>
                            <div class="text-sm text-gray-600 sm:text-right">
                                <time datetime="{{ $log['time']->toIso8601String() }}">{{ $log['time']->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</time>
                                @if ($showIp && $log['ip'])
                                    <p class="text-xs">IP {{ $log['ip'] }}</p>
                                @endif
                            </div>
                        </div>
                        @if ($log['changes'])
                            <details class="mt-3">
                                <summary class="w-fit cursor-pointer rounded text-sm font-semibold text-indigo-600 hover:underline focus-visible:ring-2 focus-visible:ring-indigo-500">View changes</summary>
                                <dl class="mt-3 grid gap-3 rounded-lg bg-gray-50 p-3 sm:p-4">
                                    @foreach ($log['changes'] as $field => $change)
                                        <div class="grid gap-2 text-sm sm:grid-cols-3">
                                            <dt class="break-words font-medium text-gray-900">{{ \App\Support\DocumentAudit::fieldLabel($field) }}</dt>
                                            <dd class="min-w-0">
                                                <span class="block text-xs font-medium text-gray-600">Before</span>
                                                <span class="block whitespace-pre-wrap break-words text-gray-700">{{ $displayValue($change['before']) }}</span>
                                            </dd>
                                            <dd class="min-w-0">
                                                <span class="block text-xs font-medium text-gray-600">After</span>
                                                <span class="block whitespace-pre-wrap break-words text-gray-900">{{ $displayValue($change['after']) }}</span>
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </details>
                        @endif
                    </li>
                @empty
                    <li class="p-8 text-center text-sm text-gray-600">No activity for this PR yet.</li>
                @endforelse
            </ol>
            {{ $logs->links() }}
        </div>
    </div>
</x-app-layout>
