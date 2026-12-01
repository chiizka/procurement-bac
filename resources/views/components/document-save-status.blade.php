@if (session('status'))
    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-md bg-green-50 p-3 text-sm text-green-800">
        <p role="status">{{ session('status') }}</p>
        @if (session('document_edit_log_id') && ($log = \App\Models\DocumentEditLog::find(session('document_edit_log_id'))))
            <x-edit-log-dialog :log="$log" />
        @endif
    </div>
@endif
