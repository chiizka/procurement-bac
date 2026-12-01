@props(['document'])
@if ($document?->exists)
    @php
        $logs = \App\Models\DocumentEditLog::where('document_type', $document->getMorphClass())
            ->where('document_id', $document->id)->latest('id')->paginate(10, ['*'], 'edit_log_page');
    @endphp
    <section class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200 sm:p-10" aria-label="Edit history">
        <h3 class="text-lg font-semibold text-gray-900">Edit history</h3>
        @forelse ($logs as $log)
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 pt-4">
                <p class="text-sm font-medium text-gray-900">{{ $log->editor_name }} <span class="font-normal text-gray-600">· {{ $log->created_at->timezone('Asia/Singapore')->format('M d, Y g:i A') }} (SGT)</span></p>
                <x-edit-log-dialog :log="$log" />
            </div>
        @empty
            <p class="mt-3 text-sm text-gray-500">No edits recorded yet.</p>
        @endforelse
        @if ($logs->hasPages())<div class="mt-4">{{ $logs->links() }}</div>@endif
    </section>
@endif
