@props(['label', 'complete' => false, 'started' => false, 'next' => false, 'skipped' => false])
@php
    $status = $complete ? 'Created' : ($skipped ? 'No award' : ($started ? 'In progress' : 'Not started'));
    $style = $complete ? 'bg-green-50 text-green-700' : ($next ? 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-300' : 'bg-gray-100 text-gray-600');
@endphp
<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium {{ $style }}" title="{{ $label }}: {{ $status }}" aria-label="{{ $label }}: {{ $status }}{{ $next ? ', next stage' : '' }}">
    {{ $label }}
    @if ($complete)
        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="m4 10 4 4 8-8" stroke-linecap="round" stroke-linejoin="round" /></svg>
    @endif
</span>
