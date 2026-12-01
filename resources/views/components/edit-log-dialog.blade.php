@props(['log', 'linkText' => 'View changes'])

@php($displayValue = fn ($value) => $value === null || $value === '' || $value === [] ? '—' : (is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (is_bool($value) ? ($value ? 'Yes' : 'No') : $value)))
<div x-data>
    <button type="button" @click="$refs.changes.showModal()" class="rounded text-sm font-semibold text-indigo-600 hover:underline focus-visible:ring-2 focus-visible:ring-indigo-500">{{ $linkText }}</button>
    <x-notice-dialog heading="Document changes" x-ref="changes">
        <p class="mt-2 text-sm text-gray-600">{{ $log->editor_name }} · {{ $log->created_at->timezone('Asia/Singapore')->format('M d, Y g:i A') }} (SGT)</p>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full table-fixed text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-600"><tr><th scope="col" class="p-2">Field</th><th scope="col" class="p-2">Before</th><th scope="col" class="p-2">After</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($log->changes as $field => $change)
                        <tr class="align-top">
                            <th scope="row" class="break-words p-2 font-medium text-gray-700">{{ \App\Support\DocumentAudit::fieldLabel($field) }}</th>
                            <td class="whitespace-pre-wrap break-words p-2 text-gray-600">{{ $displayValue($change['before']) }}</td>
                            <td class="whitespace-pre-wrap break-words p-2 text-gray-900">{{ $displayValue($change['after']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <form method="dialog" class="mt-6 flex justify-end">
            <x-secondary-button type="submit" autofocus>Close</x-secondary-button>
        </form>
    </x-notice-dialog>
</div>
