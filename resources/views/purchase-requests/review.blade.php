<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-2xl font-bold text-gray-900 leading-tight">PRs awaiting review</h2>
            <a href="{{ route('purchase-requests.index') }}" class="text-sm text-gray-600 hover:underline">Back to purchase requests</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-6 sm:px-10">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            @if ($purchaseRequests->isEmpty())
                <section class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200 sm:p-10">
                    <h3 class="text-xl font-bold text-gray-900">Nothing to review</h3>
                    <p class="mt-2 text-sm text-gray-500">Submitted PRs will show up here, oldest first.</p>
                </section>
            @else
                <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Request</th>
                                <th class="px-4 py-3">Office / Section</th>
                                <th class="px-4 py-3">Purpose</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3">Submitted by</th>
                                <th class="px-4 py-3">Submitted</th>
                                <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($purchaseRequests as $pr)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-900">
                                        {{ $pr->label() }}
                                        @if ($pr->review_snapshot)
                                            <span class="ml-2 rounded bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">Resubmitted with changes</span>
                                        @endif
                                        @if (filled($pr->pr_no))
                                            <span class="block text-xs font-normal text-gray-500">PR {{ $pr->pr_no }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">{{ $pr->office_section }}</td>
                                    <td class="px-4 py-3">{{ \Illuminate\Support\Str::limit($pr->purpose, 60) }}</td>
                                    <td class="px-4 py-3 text-right">{{ number_format($pr->total_amount, 2) }}</td>
                                    <td class="px-4 py-3">{{ $pr->creator?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        {{ $pr->submitted_at?->timezone('Asia/Manila')->format('M d, Y g:i A') }}
                                        <span class="block text-xs text-gray-500">{{ $pr->submitted_at?->diffForHumans() }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('purchase-requests.show', $pr) }}"
                                           class="rounded-md bg-gray-800 px-3 py-1.5 text-sm font-medium text-white hover:bg-gray-700">Review</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-6">{{ $purchaseRequests->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>