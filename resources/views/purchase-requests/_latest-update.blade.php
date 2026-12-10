@if ($event)
    <div class="text-xs leading-4">
        <p class="break-words font-medium text-gray-900">{{ $event['label'] ?: $event['document'] }} {{ strtolower($event['action']) }}</p>
        <p class="break-words text-gray-700">{{ $event['actor'] ?: 'Unknown user' }}</p>
        <time datetime="{{ $event['time']->toIso8601String() }}" class="text-xs text-gray-600">{{ $event['time']->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</time>
    </div>
@else
    <p class="text-xs text-gray-500">No activity recorded</p>
@endif
