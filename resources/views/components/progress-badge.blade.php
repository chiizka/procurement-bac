@props(['label', 'complete' => false, 'started' => false])
<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium {{ $complete ? 'bg-green-50 text-green-700' : ($started ? 'bg-amber-50 text-amber-700' : 'bg-gray-100 text-gray-600') }}" title="{{ $label }}: {{ $complete ? 'Created' : ($started ? 'In progress' : 'Not started') }}" aria-label="{{ $label }}: {{ $complete ? 'Created' : ($started ? 'In progress' : 'Not started') }}">
    {{ $label }}
    @if ($complete)
        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="m4 10 4 4 8-8" stroke-linecap="round" stroke-linejoin="round" /></svg>
    @endif
</span>
