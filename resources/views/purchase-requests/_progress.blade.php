@php
    $stages = [
        'RFQ' => fn ($rfq) => $rfq,
        'TWG' => fn ($rfq) => $rfq->twgReport,
        'Abstract' => fn ($rfq) => $rfq->twgReport?->abstractOfQuotation,
        'PO/JO' => fn ($rfq) => $rfq->twgReport?->abstractOfQuotation?->purchaseOrder ?? $rfq->twgReport?->abstractOfQuotation?->jobOrder,
    ];
@endphp
@foreach ($stages as $label => $document)
    @php
        $documents = $rfqs->map($document)->filter();
        $complete = $rfqs->isNotEmpty() && $documents->count() === $rfqs->count()
            && $documents->every(fn ($doc) => $doc->status === \App\Enums\DocStatus::Created);
    @endphp
    <x-progress-badge :label="$label" :complete="$complete" :started="$documents->isNotEmpty()" />
@endforeach
