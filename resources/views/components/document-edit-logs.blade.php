@props(['document'])
@if ($document?->exists)
    @php
        $logs = \App\Models\DocumentEditLog::where('document_type', $document->getMorphClass())
            ->where('document_id', $document->id)->latest('id')->paginate(10, ['*'], 'edit_log_page');
        $displayValue = fn ($value) => $value === null || $value === '' || $value === [] ? '—' : (is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (is_bool($value) ? ($value ? 'Yes' : 'No') : $value));
    @endphp
    <section class="rounded-lg border border-gray-200 bg-white p-5 sm:p-6" aria-label="Edit history">
        <h3 class="text-lg font-semibold text-gray-900">Edit history</h3>
        @forelse ($logs as $log)
            <details class="mt-4 border-t border-gray-200 pt-4">
                <summary class="cursor-pointer text-sm font-medium text-gray-900">
                    {{ $log->editor_name }} <span class="font-normal text-gray-600">&middot; {{ $log->created_at->timezone('Asia/Singapore')->format('M d, Y g:i A') }} (SGT)</span>
                </summary>
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs uppercase text-gray-500"><tr><th class="px-3 py-2">Field</th><th class="px-3 py-2">Before</th><th class="px-3 py-2">After</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($log->changes as $field => $change)
                                <tr class="align-top">
                                    <th scope="row" class="px-3 py-2 font-medium text-gray-700">{{ \App\Support\DocumentAudit::fieldLabel($field) }}</th>
                                    <td class="max-w-sm whitespace-pre-wrap break-words px-3 py-2 text-gray-600">{{ $displayValue($change['before']) }}</td>
                                    <td class="max-w-sm whitespace-pre-wrap break-words px-3 py-2 text-gray-900">{{ $displayValue($change['after']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @empty
            <p class="mt-3 text-sm text-gray-500">No edits recorded yet.</p>
        @endforelse
        @if ($logs->hasPages())<div class="mt-4">{{ $logs->links() }}</div>@endif
    </section>
@endif
