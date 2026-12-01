@props(['href', 'preview' => false, 'label' => null, 'primary' => false])
<a href="{{ $href }}" @if ($preview) target="_blank" rel="noopener noreferrer" @endif
   @if ($label) aria-label="{{ $label }}{{ $preview ? ' (opens in a new tab)' : '' }}" @endif
   {{ $attributes->class([
      'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm shadow-sm focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2',
      'bg-indigo-600 font-semibold text-white hover:bg-indigo-500' => $primary,
      'border border-gray-300 bg-white font-medium text-gray-700 hover:bg-gray-50' => ! $primary,
   ]) }}>
    {{ $slot }}
    @if ($preview)
        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 14 15 5M6 5h9v9" stroke-linecap="round" stroke-linejoin="round" /></svg>
    @endif
</a>
