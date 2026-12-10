<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-2xl font-bold text-gray-900 leading-tight">{{ $overviewTitle }}</h2>
            <a href="{{ route('purchase-requests.index', $list) }}" class="text-sm text-gray-600 hover:underline">Back to purchase requests</a>
        </div>
    </x-slot>
    <div class="py-8">
        <div class="max-w-5xl mx-auto px-6 sm:px-10">
            @include('purchase-requests._overview')
        </div>
    </div>
</x-app-layout>
