<x-app-layout>
    <x-slot name="header"><div class="flex flex-wrap items-center gap-3"><h2 class="text-xl font-semibold text-gray-800">Job Order {{ $jo->jo_no }}</h2><x-status-chip :status="$jo->status->value" /></div></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('job-orders._form', ['action' => route('job-orders.update', $jo), 'method' => 'PUT'])
    </div></div>
</x-app-layout>
