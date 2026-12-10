{{-- Expects: $changes (from PrChanges::diff), $pr --}}
@php
    $typeLabel = fn ($v) => ucfirst(str_replace('_', ' ', (string) $v));
    $itemName = fn ($item) => \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before((string) $item['description'], "\n"), 70);
    $cell = fn ($v) => $v === '' ? '(empty)' : $v;
@endphp
<div class="mt-5 rounded-lg border border-gray-200" aria-labelledby="changes-heading">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 bg-gray-50 px-4 py-3">
        <h4 id="changes-heading" class="font-semibold text-gray-900">
            {{ $pr->status === \App\Enums\DocStatus::Reopened ? 'Changes so far' : 'What the end user changed' }}
        </h4>
        <span class="text-xs text-gray-500">Compared with the PR as it was when you clicked Allow editing</span>
    </div>

    @if (! $changes['any'])
        <p class="px-4 py-4 text-sm text-gray-600">No changes yet.</p>
    @else
        <div class="space-y-6 px-4 py-4 text-sm">

            @if ($changes['header'])
                <div>
                    <h5 class="font-medium text-gray-900">Request details</h5>
                    <div class="mt-2 overflow-x-auto">
                        <table class="min-w-full text-left">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr><th class="py-1 pr-4">Field</th><th class="py-1 pr-4">Before</th><th class="py-1">After</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 align-top">
                                @foreach ($changes['header'] as $row)
                                    <tr>
                                        <td class="py-2 pr-4 font-medium text-gray-700">{{ $row['label'] }}</td>
                                        <td class="py-2 pr-4"><span class="whitespace-pre-line rounded bg-red-50 px-2 py-0.5 text-red-800">{{ $cell($row['before']) }}</span></td>
                                        <td class="py-2"><span class="whitespace-pre-line rounded bg-green-50 px-2 py-0.5 text-green-800">{{ $cell($row['after']) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($changes['added'])
                <div>
                    <h5 class="font-medium text-gray-900">Added lines ({{ count($changes['added']) }})</h5>
                    <ul class="mt-2 space-y-1">
                        @foreach ($changes['added'] as $item)
                            <li class="rounded bg-green-50 px-3 py-2 text-green-900">
                                <span class="font-medium">+ {{ $itemName($item) }}</span>
                                @if ($item['line_type'] === 'item')
                                    <span class="text-green-800"> &middot; {{ $item['quantity'] }} {{ $item['unit'] }} &times; {{ $item['unit_cost'] }}</span>
                                @else
                                    <span class="text-green-800"> &middot; {{ $typeLabel($item['line_type']) }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($changes['removed'])
                <div>
                    <h5 class="font-medium text-gray-900">Removed lines ({{ count($changes['removed']) }})</h5>
                    <ul class="mt-2 space-y-1">
                        @foreach ($changes['removed'] as $item)
                            <li class="rounded bg-red-50 px-3 py-2 text-red-900">
                                <span class="font-medium line-through">&minus; {{ $itemName($item) }}</span>
                                @if ($item['line_type'] === 'item')
                                    <span class="text-red-800"> &middot; {{ $item['quantity'] }} {{ $item['unit'] }} &times; {{ $item['unit_cost'] }}</span>
                                @else
                                    <span class="text-red-800"> &middot; {{ $typeLabel($item['line_type']) }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($changes['changed'])
                <div>
                    <h5 class="font-medium text-gray-900">Edited lines ({{ count($changes['changed']) }})</h5>
                    <div class="mt-2 space-y-4">
                        @foreach ($changes['changed'] as $entry)
                            <div class="rounded border border-gray-200">
                                <p class="border-b border-gray-200 bg-gray-50 px-3 py-2 font-medium text-gray-800">{{ $itemName($entry['item']) }}</p>
                                <table class="min-w-full text-left">
                                    <tbody class="divide-y divide-gray-100 align-top">
                                        @foreach ($entry['fields'] as $f)
                                            <tr>
                                                <td class="px-3 py-2 font-medium text-gray-700">{{ $f['label'] }}</td>
                                                <td class="px-3 py-2"><span class="whitespace-pre-line rounded bg-red-50 px-2 py-0.5 text-red-800">{{ $f['label'] === 'Type' ? $typeLabel($cell($f['before'])) : $cell($f['before']) }}</span></td>
                                                <td class="px-3 py-2"><span class="whitespace-pre-line rounded bg-green-50 px-2 py-0.5 text-green-800">{{ $f['label'] === 'Type' ? $typeLabel($cell($f['after'])) : $cell($f['after']) }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($changes['total'])
                <p class="border-t border-gray-200 pt-3 font-medium text-gray-900">
                    Total:
                    <span class="rounded bg-red-50 px-2 py-0.5 text-red-800">PhP {{ number_format((float) $changes['total']['before'], 2) }}</span>
                    &rarr;
                    <span class="rounded bg-green-50 px-2 py-0.5 text-green-800">PhP {{ number_format((float) $changes['total']['after'], 2) }}</span>
                </p>
            @endif
        </div>
    @endif
</div>