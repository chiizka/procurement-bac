@props(['href', 'preview' => false, 'label' => null, 'primary' => false, 'iconOnly' => false, 'color' => null])

@php
    $appearance = match (true) {
        $primary => 'bg-indigo-600 font-semibold text-white hover:bg-indigo-500',
        $color === 'indigo' => 'border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100',
        $color === 'teal' => 'border border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100',
        $color === 'violet' => 'border border-violet-200 bg-violet-50 text-violet-700 hover:bg-violet-100',
        default => 'border border-gray-300 bg-white font-medium text-gray-700 hover:bg-gray-50',
    };
@endphp
<a href="{{ $href }}" @if ($preview) target="_blank" rel="noopener noreferrer" @endif
   @if ($label) aria-label="{{ $label }}{{ $preview ? ' (opens in a new tab)' : '' }}" @endif
   @if ($iconOnly) title="{{ $label }}" @endif
   {{ $attributes->class([
      'inline-flex items-center justify-center rounded-lg text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2',
      'size-9 shrink-0' => $iconOnly,
      'min-h-11 gap-2 px-4 py-2.5' => ! $iconOnly,
      $appearance,
   ]) }}>
    {{ $slot }}
    @if ($preview)
        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 14 15 5M6 5h9v9" stroke-linecap="round" stroke-linejoin="round" /></svg>
    @endif
</a>
