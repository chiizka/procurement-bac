@props(['order', 'approver'])

@php
    $times = array_filter([
        $approver => $order->approver_signed_at,
        'Accountant' => $order->accountant_signed_at,
        'Supplier' => $order->supplier_signed_at,
    ]);
@endphp

@if ($times)
    <section class="rounded-lg bg-white p-6 text-sm shadow-sm">
        <h3 class="font-semibold text-gray-900">Signing dates and times</h3>
        <dl class="mt-3 grid gap-3 sm:grid-cols-3">
            @foreach ($times as $signatory => $signedAt)
                <div><dt>{{ $signatory }}</dt><dd><x-signed-at :value="$signedAt" /></dd></div>
            @endforeach
        </dl>
    </section>
@endif
