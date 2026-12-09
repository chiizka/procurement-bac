@php
    $input = 'block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500';
    $locked = $jo?->status === \App\Enums\DocStatus::Created;
    $sid = (string) old('twg_supplier_id', $jo?->twg_supplier_id ?? $defaultSupplierId);
    $current = [
        'name' => old('supplier_name', $jo?->supplier_name ?? ($suppliers[$sid]['name'] ?? '')),
        'address' => old('supplier_address', $jo?->supplier_address ?? ($suppliers[$sid]['address'] ?? '')),
        'tin' => old('supplier_tin', $jo?->supplier_tin ?? ($suppliers[$sid]['tin'] ?? '')),
        'contact_no' => old('supplier_contact_no', $jo?->supplier_contact_no ?? ($suppliers[$sid]['contact_no'] ?? '')),
    ];
    $deductions = old('deductions', $jo?->deductions ?? []);
    $places = \App\Support\PoOptions::places();
    $place = old('place_of_delivery', $jo?->place_of_delivery);
@endphp
<form data-document-form method="POST" action="{{ $action }}" class="space-y-6"
      x-data="{
          suppliers: @js($suppliers),
          supplierId: @js($sid),
          f: @js($current),
          deductions: @js(array_values($deductions)),
          money(n) { return Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
          get lines() { return this.suppliers[this.supplierId]?.lines ?? []; },
          get total() { return Number(this.suppliers[this.supplierId]?.total ?? 0); },
          get deducted() { return this.deductions.reduce((s, d) => s + (parseFloat(d.amount) || 0), 0); },
          get due() { return this.total - this.deducted; },
          pickSupplier() {
              const s = this.suppliers[this.supplierId];
              if (!s) return;
              this.f = { name: s.name, address: s.address ?? '', tin: s.tin ?? '', contact_no: s.contact_no ?? '' };
          },
      }">
    @csrf
    @if ($method === 'PUT') @method('PUT') @endif
    @if ($errors->any())
        <div role="alert" class="rounded-md bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold">Please fix the following:</p>
            <ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="rounded-lg bg-white p-6 shadow-sm">
        <h3 class="font-semibold text-gray-900">Job Order</h3>
        <p class="mt-2 text-sm text-gray-500">Abstract {{ $abstract->abstract_no }} &middot; TWG {{ $twg->twg_no }} &middot; RFQ {{ $twg->rfq->rfq_no }}. Work items and prices come from the awarded supplier's TWG quotation.</p>
        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div><label for="jo_no" class="mb-1 block text-sm font-medium">Project Reference No.</label><input id="jo_no" name="jo_no" value="{{ old('jo_no', $jo?->jo_no) }}" required maxlength="50" placeholder="e.g. JO 2026-08-076" @readonly($locked) class="{{ $input }} {{ $locked ? 'bg-gray-100' : '' }}">@if ($locked)<p class="mt-1 text-xs text-gray-500">Locked once Created.</p>@endif</div>
            <div><label for="jo_date" class="mb-1 block text-sm font-medium">Date</label><input id="jo_date" type="date" name="jo_date" required value="{{ old('jo_date', $jo?->jo_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="{{ $input }}"></div>
            <div><label for="account_of" class="mb-1 block text-sm font-medium">Account of (optional)</label><input id="account_of" name="account_of" maxlength="255" value="{{ old('account_of', $jo?->account_of) }}" class="{{ $input }}"></div>
        </div>
    </section>

    <section class="rounded-lg bg-white p-6 shadow-sm">
        <h3 class="font-semibold text-gray-900">Supplier</h3>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label for="twg_supplier_id" class="mb-1 block text-sm font-medium">Awarded supplier</label>
                <select id="twg_supplier_id" name="twg_supplier_id" x-model="supplierId" @change="pickSupplier()" required class="{{ $input }} sm:max-w-xl">
                    @foreach ($suppliers as $supplier)<option value="{{ $supplier['id'] }}">{{ $supplier['name'] }}{{ $supplier['quoted'] ? '' : ' (no quotation)' }}</option>@endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">Choosing a supplier fills in its details from the suppliers list when it has a match. You can still edit them below.</p>
            </div>
            <div><label for="supplier_name" class="mb-1 block text-sm font-medium">Supplier name</label><input id="supplier_name" name="supplier_name" x-model="f.name" required maxlength="255" class="{{ $input }}"></div>
            <div><label for="supplier_address" class="mb-1 block text-sm font-medium">Address</label><input id="supplier_address" name="supplier_address" x-model="f.address" maxlength="255" class="{{ $input }}"></div>
            <div><label for="supplier_tin" class="mb-1 block text-sm font-medium">TIN</label><input id="supplier_tin" name="supplier_tin" x-model="f.tin" maxlength="50" class="{{ $input }}"></div>
            <div><label for="supplier_contact_no" class="mb-1 block text-sm font-medium">CP No.</label><input id="supplier_contact_no" name="supplier_contact_no" x-model="f.contact_no" maxlength="100" class="{{ $input }}"></div>
        </div>
    </section>

    <section class="rounded-lg bg-white p-6 shadow-sm">
        <h3 class="font-semibold text-gray-900">Delivery</h3>
        <p class="mt-2 text-sm text-gray-500">Prints as: "Please deliver within <em>[period]</em> upon receipt of this ORDER the following item/s to the <em>[place]</em>".</p>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div><label for="delivery_period" class="mb-1 block text-sm font-medium">Deliver within</label><input id="delivery_period" name="delivery_period" maxlength="100" value="{{ old('delivery_period', $jo?->delivery_period) }}" placeholder="e.g. 3 days or 7 working days" class="{{ $input }}"></div>
            <div class="sm:col-span-2"><label for="place_of_delivery" class="mb-1 block text-sm font-medium">Place of delivery</label>
                <select id="place_of_delivery" name="place_of_delivery" class="{{ $input }}">
                    <option value="">Not selected</option>
                    @foreach ($places as $option)<option value="{{ $option }}" @selected($place === $option)>{{ $option }}</option>@endforeach
                    @if (filled($place) && ! in_array($place, $places, true))<option value="{{ $place }}" selected>{{ $place }}</option>@endif
                </select>
            </div>
        </div>
    </section>

    <section class="rounded-lg bg-white p-6 shadow-sm">
        <h3 class="font-semibold text-gray-900">Description of work</h3>
        <p class="mt-1 text-sm text-gray-500">Copied from the RFQ and priced from the awarded supplier's quotation. To change a line or price, fix it in the TWG report.</p>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs text-gray-600"><tr><th class="p-3 text-right">Qty</th><th class="p-3">Unit</th><th class="p-3">Description of work</th><th class="p-3 text-right">Unit cost</th><th class="p-3 text-right">Total amount</th></tr></thead>
                <tbody class="divide-y divide-gray-200">
                    <template x-for="(line, i) in lines" :key="i">
                        <tr class="align-top">
                            <td class="p-3 text-right" x-text="line.quantity === null ? '' : Number(line.quantity)"></td>
                            <td class="p-3" x-text="line.unit"></td>
                            <td class="p-3 whitespace-pre-line" :class="line.line_type === 'lot_header' ? 'font-semibold' : ''" x-text="line.description"></td>
                            <td class="p-3 text-right" x-text="line.unit_cost === null ? '' : money(line.unit_cost)"></td>
                            <td class="p-3 text-right" x-text="line.amount === null ? '' : money(line.amount)"></td>
                        </tr>
                    </template>
                    <tr x-show="lines.length === 0"><td colspan="5" class="p-3 text-gray-500">This supplier has no quoted items.</td></tr>
                </tbody>
                <tfoot><tr class="font-semibold"><td colspan="4" class="p-3 text-right">Total</td><td class="p-3 text-right" x-text="money(total)"></td></tr></tfoot>
            </table>
        </div>
    </section>

    <section class="rounded-lg bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3"><h3 class="font-semibold text-gray-900">Deductions</h3><button type="button" @click="deductions.push({label: '', rate: '', amount: ''})" class="rounded-md border px-3 py-2 text-sm hover:bg-gray-50">+ Deduction</button></div>
        <p class="mt-2 text-sm text-gray-500">Typed by hand for now. Nothing is computed from tax rates. Grand total is the total less the amounts below. Rows with no amount are ignored.</p>
        <div class="mt-4 space-y-3"><template x-for="(row, index) in deductions" :key="index">
            <div class="grid grid-cols-1 items-start gap-3 sm:grid-cols-12">
                <input :name="`deductions[${index}][label]`" x-model="row.label" aria-label="Deduction label (optional)" placeholder="Label (optional)" maxlength="100" class="{{ $input }} sm:col-span-4">
                <input :name="`deductions[${index}][rate]`" x-model="row.rate" aria-label="Deduction rate" placeholder="Rate, e.g. 5%" maxlength="20" class="{{ $input }} sm:col-span-3">
                <input :name="`deductions[${index}][amount]`" x-model="row.amount" type="number" min="0" step="0.01" aria-label="Deduction amount" placeholder="Amount" class="{{ $input }} text-right sm:col-span-4">
                <button type="button" @click="deductions.splice(index, 1)" class="min-h-10 text-sm text-red-600 hover:underline sm:col-span-1">Remove</button>
            </div>
        </template></div>
        <dl class="mt-5 space-y-1 text-sm sm:max-w-sm">
            <div class="flex justify-between"><dt>Total</dt><dd x-text="money(total)"></dd></div>
            <div class="flex justify-between"><dt>Deductions</dt><dd x-text="money(deducted)"></dd></div>
            <div class="flex justify-between border-t pt-1 font-semibold"><dt>Grand total</dt><dd :class="due < 0 ? 'text-red-600' : ''" x-text="money(due)"></dd></div>
        </dl>
    </section>

    <section class="rounded-lg bg-white p-6 shadow-sm">
        <h3 class="font-semibold text-gray-900">Signatories</h3>
        <p class="mt-2 text-sm text-gray-500">All optional and blank by default. Leave them empty to sign by hand. The funds-available lines and "Time/Date Work Started" always print blank.</p>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="min-w-0 space-y-3">
                <div><label for="approver_name" class="mb-1 block text-sm font-medium">Approved by</label><input id="approver_name" name="approver_name" maxlength="255" value="{{ old('approver_name', $jo?->approver_name) }}" class="{{ $input }}"></div>
                <div><label for="approver_position" class="mb-1 block text-sm font-medium">Position</label><input id="approver_position" name="approver_position" maxlength="255" value="{{ old('approver_position', $jo?->approver_position) }}" class="{{ $input }}"></div>
                <x-signing-time-input name="approver_signed_at" signatory="Approved by" :value="$jo?->approver_signed_at" :input-class="$input" />
            </div>
            <div class="min-w-0 space-y-3">
                <div><label for="accountant_name" class="mb-1 block text-sm font-medium">Accountant</label><input id="accountant_name" name="accountant_name" maxlength="255" value="{{ old('accountant_name', $jo?->accountant_name) }}" class="{{ $input }}"></div>
                <x-signing-time-input name="accountant_signed_at" signatory="Accountant" :value="$jo?->accountant_signed_at" :input-class="$input" />
            </div>
            <x-signing-time-input name="supplier_signed_at" signatory="Supplier" :value="$jo?->supplier_signed_at" :input-class="$input" />
        </div>
    </section>

    <div class="flex flex-wrap items-center gap-3">
        @unless ($locked)<button type="submit" name="action" value="draft" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-50">Save as draft</button>@endunless
        <button type="submit" name="action" value="created" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ $locked ? 'Save changes' : 'Create Job Order' }}</button>
        <a data-document-cancel href="{{ \App\Support\DocumentNavigation::url($jo ?? $abstract) }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
    </div>
</form>
<x-discard-dialog />
