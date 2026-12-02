<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Activity Log</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">When</th>
                            <th class="px-4 py-3">User</th>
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
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No activity yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $logs->links() }}</div>
        </div>
    </div>
</x-app-layout>