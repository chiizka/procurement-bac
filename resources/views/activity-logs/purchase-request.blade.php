<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Logs &mdash; PR {{ $pr->pr_no }}</h2>
            <a href="{{ route('purchase-requests.index') }}" class="text-sm text-gray-600 hover:underline">Back to list</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" class="flex items-center gap-2">
                <label for="document" class="text-sm text-gray-600">Document</label>
                <select id="document" name="document" onchange="this.form.submit()"
                        class="rounded-md border-gray-300 shadow-sm text-sm">
                    <option value="">All documents</option>
                    @foreach ([
                        \App\Models\PurchaseRequest::class => 'Purchase Request',
                        \App\Models\Rfq::class => 'RFQ',
                        \App\Models\TwgReport::class => 'TWG Report',
                        \App\Models\AbstractOfQuotation::class => 'Abstract',
                        \App\Models\PurchaseOrder::class => 'Purchase Order',
                        \App\Models\JobOrder::class => 'Job Order',
                    ] as $class => $label)
                        <option value="{{ $class }}" @selected(request('document') === $class)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">When</th>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Document</th>
                            <th class="px-4 py-3">Action</th>
                            <th class="px-4 py-3">Record</th>
                            <th class="px-4 py-3">Changes</th>
                            <th class="px-4 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($logs as $log)
                            <tr class="align-top">
                                <td class="px-4 py-2 whitespace-nowrap">{{ $log->created_at->format('M d, Y g:i A') }}</td>
                                <td class="px-4 py-2">{{ $log->user?->name ?? '—' }}</td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ $log->document }}</td>
                                <td class="px-4 py-2">{{ ucfirst($log->action) }}</td>
                                <td class="px-4 py-2">{{ $log->subject_label }}</td>
                                <td class="px-4 py-2">
                                    @foreach ($log->changes ?? [] as $field => [$old, $new])
                                        <div class="text-xs">
                                            <span class="font-medium">{{ $field }}</span>:
                                            <span class="text-gray-500">{{ \Illuminate\Support\Str::limit(is_scalar($old) ? $old : json_encode($old), 40) }}</span>
                                            &rarr;
                                            {{ \Illuminate\Support\Str::limit(is_scalar($new) ? $new : json_encode($new), 40) }}
                                        </div>
                                    @endforeach
                                </td>
                                <td class="px-4 py-2 whitespace-nowrap text-gray-500">{{ $log->ip_address }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No activity for this PR yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $logs->links() }}</div>
        </div>
    </div>
</x-app-layout>