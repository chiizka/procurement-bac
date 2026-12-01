@props(['heading'])

<dialog {{ $attributes->class(['m-auto max-h-[85dvh] w-[calc(100%_-_2rem)] max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 text-gray-900 shadow-sm ring-1 ring-gray-200 backdrop:bg-gray-900/40 sm:p-8']) }}
        aria-label="{{ $heading }}">
    <h3 class="text-xl font-bold">{{ $heading }}</h3>
    {{ $slot }}
</dialog>
