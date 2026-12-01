@php
    $stages = \App\Support\LotWorkflow::LABELS;
@endphp
@foreach ($stages as $stage => $label)
    @php
        $documents = $rfqs->map(fn ($rfq) => \App\Support\LotWorkflow::documents($rfq)[$stage])->filter();
        $complete = $rfqs->isNotEmpty() && $documents->count() === $rfqs->count()
            && $documents->every(fn ($doc) => $doc->status === \App\Enums\DocStatus::Created);
    @endphp
    <x-progress-badge :label="$label" :complete="$complete" :started="$documents->isNotEmpty()" />
@endforeach
