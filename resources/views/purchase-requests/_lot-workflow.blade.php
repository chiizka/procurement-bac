@php
    $documents = \App\Support\LotWorkflow::documents($rfq);
    $labels = \App\Support\LotWorkflow::LABELS;
    $labels[3] = match (true) {
        $documents[3] instanceof \App\Models\PurchaseOrder => 'PO',
        $documents[3] instanceof \App\Models\JobOrder => 'JO',
        default => 'PO/JO',
    };
    $skipped = $documents[2]?->status === \App\Enums\DocStatus::Created
        && $documents[2]->recommendation !== 'award' && ! $documents[3];
@endphp
<ol class="mt-3 flex flex-wrap items-center gap-2" aria-label="Lot workflow">
    @foreach ($labels as $stage => $label)
        <li>
            <x-progress-badge :label="$label" :complete="$documents[$stage]?->status === \App\Enums\DocStatus::Created"
                :started="(bool) $documents[$stage]" :next="($next['stage'] ?? null) === $stage" :skipped="$stage === 3 && $skipped" />
        </li>
    @endforeach
</ol>
