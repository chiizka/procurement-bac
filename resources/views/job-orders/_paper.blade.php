@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $deductions = $jo->deductions ?? [];
    $n = 0;
@endphp
<style>
    .jo-paper { box-sizing: border-box; width: 210mm; min-height: 297mm; padding: 10mm 12mm; margin: 0 auto; background: white; color: #111; font: 8.5pt/1.3 Arial, Helvetica, sans-serif; overflow-wrap: anywhere; print-color-adjust: exact; }
    .jo-head { text-align: center; line-height: 1.5; }
    .jo-head .jo-dole { font-weight: bold; }
    .jo-head .jo-sub { font-style: italic; }
    .jo-paper h1 { text-align: center; font-size: 11pt; font-weight: bold; margin: 8pt 0 2pt; }
    .jo-draft { text-align: center; font-weight: bold; margin: 0; }
    .jo-ref { display: flex; justify-content: space-between; align-items: flex-start; font-style: italic; }
    .jo-ref dl { margin: 0; display: grid; grid-template-columns: auto auto; gap: 0 10pt; }
    .jo-ref dd { margin: 0; text-align: center; min-width: 30mm; }
    .jo-to { display: grid; grid-template-columns: 12mm 1fr; margin-top: 8pt; }
    .jo-to .jo-name { font-weight: bold; }
    .jo-to p { margin: 0 0 1pt; }
    .jo-sir { margin: 3pt 0 0; font-style: italic; }
    .jo-intro { margin: 10pt 0 12pt; text-align: justify; }
    .jo-table { width: 100%; border-collapse: collapse; table-layout: fixed; border: 1pt solid #111; }
    .jo-table th { border: 1pt solid #111; padding: 3pt 2pt; text-align: center; font-weight: bold; }
    .jo-table td { padding: 2.5pt 4pt; vertical-align: top; border-left: 1pt solid #111; border-right: 1pt solid #111; }
    .jo-center { text-align: center; }
    .jo-right { text-align: right; font-variant-numeric: tabular-nums; }
    .jo-desc { white-space: pre-line; }
    .jo-bold { font-weight: bold; }
    .jo-it { font-style: italic; }
    .jo-fill td { height: 22mm; }
    .jo-subtotal { border-top: 1pt solid #111; }
    .jo-note { border: 1pt solid #111; border-top: 0; padding: 2pt 3pt; font-style: italic; }
.jo-sign { display: grid; grid-template-columns: 1fr 38mm; margin-top: 14pt; break-inside: avoid; }
    .jo-sign .jo-start { align-self: end; width: 38mm; border-top: .8pt solid #111; font-style: italic; padding-top: 1pt; }
    .jo-sign .jo-supplier { text-align: center; justify-self: end; width: max-content; max-width: 110mm; margin-right: 3mm; }
    .jo-sign .jo-supplier strong { display: block; text-transform: uppercase; }
.jo-lower { display: grid; grid-template-columns: 1fr 38mm; margin-top: 8pt; break-inside: avoid; }
    .jo-funds p { margin: 0; }
    .jo-acct { text-align: center; position: absolute; left: 45mm; width: 80mm; margin: 0; }
    .jo-funds { position: relative; }
    .jo-acct strong { display: block; text-transform: uppercase; min-height: 10pt; }
    .jo-approve { text-align: center; padding-top: 66pt; }
    .jo-approve .jo-by { text-align: left; margin-left: 4mm; }
    .jo-approve strong { display: block; margin-top: 16pt; text-decoration: underline; text-transform: uppercase; min-height: 10pt; }
    @page { size: A4 portrait; margin: 10mm; }
    @media print {
        body > div { min-height: 0 !important; background: white !important; }
        body > div > nav, body > div > header { display: none !important; }
        .jo-preview { overflow: visible; padding: 0 !important; }
        .jo-paper { width: auto; min-height: 0; padding: 0 0.6mm 0 0; }
        .jo-table tr { break-inside: avoid; }
    }
</style>
<article class="jo-paper" aria-label="Job Order document">
    <div class="jo-head">
        <div class="jo-dole">DEPARTMENT OF LABOR AND EMPLOYMENT</div>
        <div class="jo-sub">Regional Office No. 5</div>
        <div class="jo-sub">Legazpi City</div>
    </div>
    <h1>JOB ORDER</h1>
    @if ($jo->status === \App\Enums\DocStatus::Draft)<p class="jo-draft">DRAFT</p>@endif
    <div class="jo-ref">
        <div>ACCOUNT OF: <span style="font-style:normal">{{ $jo->account_of }}</span></div>
        <dl><dt>Project Reference No.</dt><dd>{{ $jo->jo_no }}</dd><dt style="text-align:right">Date:</dt><dd>{{ $jo->jo_date->format('m/d/Y') }}</dd></dl>
    </div>
    <div class="jo-to">
        <div>TO:</div>
        <div>
            <p class="jo-name">{{ $jo->supplier_name }}</p>
            <p>{{ $jo->supplier_address }}</p>
            @if (filled($jo->supplier_tin))<p>TIN # : {{ $jo->supplier_tin }}</p>@endif
            @if (filled($jo->supplier_contact_no))<p>CP No: {{ $jo->supplier_contact_no }}</p>@endif
        </div>
    </div>
    <p class="jo-sir">Sir:</p>
    <p class="jo-intro">Please deliver within <strong>{{ $jo->delivery_period }}</strong> upon receipt of this ORDER the following item/s to the <strong>{{ $jo->place_of_delivery }}</strong></p>

    <table class="jo-table">
        <colgroup><col style="width:9%"><col style="width:12%"><col style="width:9%"><col style="width:40%"><col style="width:14%"><col style="width:16%"></colgroup>
        <thead><tr><th>ITEM NO.</th><th>QUANTITY</th><th>UNIT</th><th>DESCRIPTION OF WORK</th><th>UNIT COST</th><th>TOTAL AMOUNT</th></tr></thead>
        <tbody>
            @foreach ($jo->items as $item)
                @if ($item->line_type === \App\Enums\LineType::Item)
                    @php($n++)
                    <tr><td class="jo-center">{{ $n }}</td><td class="jo-center">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td><td class="jo-center">{{ $item->unit }}</td><td class="jo-desc">{{ $item->description }}</td><td class="jo-right">{{ $fmt($item->unit_cost) }}</td><td class="jo-right">{{ $fmt($item->amount) }}</td></tr>
                @else
                    <tr><td></td><td></td><td></td><td class="jo-desc {{ $item->line_type === \App\Enums\LineType::LotHeader ? 'jo-bold' : '' }}">{{ $item->description }}</td><td></td><td></td></tr>
                @endif
            @endforeach
            <tr><td></td><td></td><td></td><td class="jo-center jo-bold" style="padding-top:8pt">***nothing follows***</td><td></td><td></td></tr>
            <tr class="jo-fill"><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td></td><td></td><td></td><td></td><td class="jo-right jo-bold jo-it">Total</td><td class="jo-right jo-bold">{{ $fmt($jo->total_amount) }}</td></tr>
            @foreach ($deductions as $row)
                <tr><td></td><td></td><td></td><td></td><td class="jo-center">{{ trim($row['label'].' '.$row['rate']) }}</td><td class="jo-right jo-it">{{ $fmt($row['amount']) }}</td></tr>
            @endforeach
            @if (count($deductions))
                <tr><td></td><td></td><td></td><td></td><td></td><td class="jo-right jo-bold jo-it jo-subtotal">{{ $fmt($jo->deductions_total) }}</td></tr>
            @endif
            <tr><td></td><td></td><td></td><td></td><td class="jo-right jo-bold" style="padding-top:12pt;padding-bottom:3pt">Grand Total</td><td class="jo-right jo-bold" style="padding-top:12pt;padding-bottom:3pt">{{ $fmt($jo->grand_total) }}</td></tr>
        </tbody>
    </table>
    <div class="jo-note">Note: DELAY in the delivery of the above item/s is subject to penalty of 1/10 of 1% of the total value of this ORDER for each day of delay.</div>

    <div class="jo-sign">
        <div class="jo-start">Time/Date Work Started</div>
        <div class="jo-supplier"><strong>{{ $jo->supplier_name }}</strong>Supplier<div>Date: _____________</div></div>
    </div>
    <div class="jo-lower">
        <div class="jo-funds">
            <p>FUNDS AVAILABLE:</p><p>A.A./S.A.A. No.:</p><p>Obligation No.:</p><p>Account No.:</p><p>Amount Obligated:</p><p>Balance after this</p><p>Obligation :</p>
            <div class="jo-acct" style="top:0"><strong>{{ $jo->accountant_name ?: '' }}</strong>Accountant III</div>
        </div>
        <div class="jo-approve">
            <div class="jo-by">Approved by:</div>
            <strong>{{ $jo->approver_name ?: '' }}</strong>
            <div>{{ $jo->approver_position ?: '' }}</div>
        </div>
    </div>
</article>
