@php
    $user = auth()->user();
    $isEndUser = $user->isEndUser();
    $isDraftish = ! $pr || $pr->status === \App\Enums\DocStatus::Draft;
    $input = 'mt-1 block w-full rounded-lg border-gray-300 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $rows = old('items', $pr ? $pr->items->map(fn ($i) => [
        'id' => $i->id,
        'line_type' => $i->line_type->value,
        'stock_no' => $i->stock_no,
        'unit' => $i->unit,
        'description' => $i->description,
        'quantity' => $i->quantity,
        'unit_cost' => $i->unit_cost,
    ])->values()->all() : []);
@endphp

<form data-document-form method="POST" action="{{ $action }}" class="space-y-6" x-data="{ saving: false }" @submit="if (saving) { $event.preventDefault() } else { saving = true }" @pageshow.window="saving = false">
    @csrf
    @if ($method === 'PUT') @method('PUT') @endif

    @if ($errors->any())
        <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">
            <p class="font-medium">Please fix the following:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if ($pr?->status === \App\Enums\DocStatus::Reopened && $pr->reopen_note)
        <div class="rounded-md bg-amber-50 p-4 text-sm text-amber-800">
            <p class="font-medium">BAC asked for changes</p>
            <p class="mt-1 whitespace-pre-line">{{ $pr->reopen_note }}</p>
        </div>
    @endif

    <div class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200 sm:p-10 grid grid-cols-1 gap-5 md:grid-cols-3">
        @unless ($isEndUser)
            <div>
                <label for="pr_no" class="block text-sm font-medium text-gray-700">PR No. <span class="text-gray-400">(optional)</span></label>
                <input id="pr_no" type="text" name="pr_no" value="{{ old('pr_no', $pr?->pr_no) }}" data-original="{{ $pr?->pr_no }}" maxlength="50" class="{{ $input }}" @error('pr_no') aria-invalid="true" aria-describedby="pr_no-error" @enderror>
                <x-input-error id="pr_no-error" :messages="$errors->get('pr_no')" class="mt-2" />
            </div>
        @endunless
        <div class="{{ $isEndUser ? 'md:col-span-3' : 'md:col-span-2' }}">
            <label for="title" class="block text-sm font-medium text-gray-700">Short title <span class="text-gray-400">(optional)</span></label>
            <input id="title" type="text" name="title" value="{{ old('title', $pr?->title) }}" maxlength="255" class="{{ $input }}" placeholder="Fishing supplies for CSPO" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
            <x-input-error id="title-error" :messages="$errors->get('title')" class="mt-2" />
        </div>
        <div>
            <label for="pr_date" class="block text-sm font-medium text-gray-700">PR Date <span class="text-red-600">*</span></label>
            <input id="pr_date" type="date" name="pr_date"
                   value="{{ old('pr_date', $pr?->pr_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="{{ $input }}" @error('pr_date') aria-invalid="true" aria-describedby="pr_date-error" @enderror>
            <x-input-error id="pr_date-error" :messages="$errors->get('pr_date')" class="mt-2" />
        </div>
        <div>
            <label for="entity_name" class="block text-sm font-medium text-gray-700">Entity <span class="text-red-600">*</span></label>
            <input id="entity_name" type="text" name="entity_name" value="{{ old('entity_name', $pr?->entity_name ?? 'DOLE RO5') }}" class="{{ $input }}" @error('entity_name') aria-invalid="true" aria-describedby="entity_name-error" @enderror>
            <x-input-error id="entity_name-error" :messages="$errors->get('entity_name')" class="mt-2" />
        </div>
        <div>
            <label for="office_section" class="block text-sm font-medium text-gray-700">Office / Section <span class="text-red-600">*</span></label>
            <input id="office_section" type="text" name="office_section" value="{{ old('office_section', $pr?->office_section) }}" class="{{ $input }}" placeholder="CSPO" @error('office_section') aria-invalid="true" aria-describedby="office_section-error" @enderror>
            <x-input-error id="office_section-error" :messages="$errors->get('office_section')" class="mt-2" />
        </div>
        <div>
            <label for="responsibility_center_code" class="block text-sm font-medium text-gray-700">Responsibility Center Code</label>
            <input id="responsibility_center_code" type="text" name="responsibility_center_code" value="{{ old('responsibility_center_code', $pr?->responsibility_center_code) }}" class="{{ $input }}" @error('responsibility_center_code') aria-invalid="true" aria-describedby="responsibility_center_code-error" @enderror>
            <x-input-error id="responsibility_center_code-error" :messages="$errors->get('responsibility_center_code')" class="mt-2" />
        </div>
        <div class="md:col-span-3">
            <label for="purpose" class="block text-sm font-medium text-gray-700">Purpose <span class="text-red-600">*</span></label>
            <textarea id="purpose" name="purpose" rows="2" class="{{ $input }}" @error('purpose') aria-invalid="true" aria-describedby="purpose-error" @enderror>{{ old('purpose', $pr?->purpose) }}</textarea>
            <x-input-error id="purpose-error" :messages="$errors->get('purpose')" class="mt-2" />
        </div>
        <div class="md:col-span-3">
            <label for="end_user" class="block text-sm font-medium text-gray-700">End User</label>
            <input id="end_user" type="text" name="end_user" value="{{ old('end_user', $pr?->end_user) }}" class="{{ $input }}" @error('end_user') aria-invalid="true" aria-describedby="end_user-error" @enderror>
            <x-input-error id="end_user-error" :messages="$errors->get('end_user')" class="mt-2" />
        </div>
    </div>

    <section class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200 sm:p-10" aria-labelledby="pr-signatories-heading">
        <h3 id="pr-signatories-heading" class="font-semibold text-gray-800">Signatories</h3>
        <p class="mt-1 text-sm text-gray-600">Enter the date and time shown on the signed paper form in Philippine time (PHT).</p>
        <div class="mt-4 space-y-5">
            @foreach (\App\Models\PurchaseRequest::SIGNATORY_ROLES as $role => $label)
                @php($signedAt = $role.'_signed_at')
                <div class="grid grid-cols-1 items-start gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <label for="{{ $role }}" class="text-sm font-medium text-gray-700 sm:col-span-2 lg:col-span-1 lg:self-center">{{ $label }}</label>
                    <input id="{{ $role }}" type="text" name="{{ $role }}" value="{{ old($role, $pr?->{$role}) }}" maxlength="255" placeholder="Full name" aria-label="{{ $label }} name" class="{{ $input }} !mt-0 min-w-0 lg:self-center">
                    <input id="{{ $role }}_position" type="text" name="{{ $role }}_position" value="{{ old($role.'_position', $pr?->{$role.'_position'}) }}" maxlength="255" placeholder="Position" aria-label="{{ $label }} position" class="{{ $input }} !mt-0 min-w-0 lg:self-center">
                    <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                        <label for="{{ $signedAt }}" class="block text-sm font-medium text-gray-700">Date and time signed<span class="sr-only"> for {{ $label }}</span></label>
                        <input id="{{ $signedAt }}" type="datetime-local" name="{{ $signedAt }}" value="{{ old($signedAt, $pr?->{$signedAt}?->format('Y-m-d\TH:i')) }}"
                               class="{{ $input }} min-w-0" @error($signedAt) aria-invalid="true" aria-describedby="{{ $signedAt }}-error" @enderror>
                        <x-input-error id="{{ $signedAt }}-error" :messages="$errors->get($signedAt)" class="mt-2" />
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Items editor --}}
    <div class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200 sm:p-10" x-data="itemsEditor(@js($rows))">
        <div class="flex items-center justify-between">
            <h3 class="font-semibold text-gray-800">Items</h3>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-left text-xs font-semibold uppercase text-gray-500">
                    <tr>
                        <th class="px-2 py-2">Type</th>
                        <th class="px-2 py-2">Stock No.</th>
                        <th class="px-2 py-2">Unit</th>
                        <th class="px-2 py-2 w-1/3">Description</th>
                        <th class="px-2 py-2">Qty</th>
                        <th class="px-2 py-2">Unit Cost</th>
                        <th class="px-2 py-2 text-right">Amount</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, i) in rows" :key="row.key">
                        <tr class="align-top border-t" :class="row.line_type === 'lot_header' ? 'bg-gray-50' : ''">
                            <td class="px-2 py-2">
                                <input type="hidden" :name="`items[${i}][id]`" :value="row.id">
                                <select :name="`items[${i}][line_type]`" x-model="row.line_type" class="{{ $input }}">
                                    <option value="item">Item</option>
                                    <option value="lot_header">Lot header</option>
                                    <option value="note">Note</option>
                                </select>
                            </td>
                            <td class="px-2 py-2"><input type="text" :name="`items[${i}][stock_no]`" x-model="row.stock_no" x-show="row.line_type === 'item'" :disabled="row.line_type !== 'item'" class="{{ $input }}"></td>
                            <td class="px-2 py-2"><input type="text" :name="`items[${i}][unit]`" x-model="row.unit" x-show="row.line_type === 'item'" :disabled="row.line_type !== 'item'" class="{{ $input }}"></td>
                            <td class="px-2 py-2">
                                <textarea rows="2" :name="`items[${i}][description]`" x-model="row.description"
                                        :placeholder="row.line_type === 'lot_header' ? 'Lot 1 - Token' : ''"
                                        :class="row.line_type === 'lot_header' ? 'font-semibold' : ''"
                                        class="{{ $input }}"></textarea>
                            </td>
                            <td class="px-2 py-2"><input type="number" step="0.01" min="0" :name="`items[${i}][quantity]`" x-model="row.quantity" x-show="row.line_type === 'item'" class="{{ $input }}"></td>
                            <td class="px-2 py-2"><input type="number" step="0.01" min="0" :name="`items[${i}][unit_cost]`" x-model="row.unit_cost" x-show="row.line_type === 'item'" class="{{ $input }}"></td>
                            <td class="px-2 py-2 text-right" x-text="fmt(amount(row))"></td>
                            <td class="px-2 py-2"><button type="button" @click="remove(i)" class="text-red-600 hover:underline">Remove</button></td>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr class="border-t font-semibold">
                        <td colspan="6" class="px-2 py-3 text-right">Total</td>
                        <td class="px-2 py-3 text-right" x-text="fmt(total)"></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" @click="add('item')" class="rounded-md border px-3 py-1.5 text-sm hover:bg-gray-50">Add item</button>
            <button type="button" @click="addLot()" class="rounded-md border px-3 py-1.5 text-sm hover:bg-gray-50">Add lot</button>
            <button type="button" @click="add('note')" class="rounded-md border px-3 py-1.5 text-sm hover:bg-gray-50">Add note</button>
        </div>
    </div>

    <div class="flex items-center gap-3">
        @if ($isEndUser)
            <button type="submit" :aria-disabled="saving.toString()" :class="{ 'opacity-70 cursor-not-allowed': saving }" name="action" value="draft"
                    class="rounded-md border px-4 py-2 text-sm font-medium hover:bg-gray-50">{{ $isDraftish ? 'Save as draft' : 'Save changes' }}</button>
            <button type="submit" :aria-disabled="saving.toString()" :class="{ 'opacity-70 cursor-not-allowed': saving }" name="action" value="submit"
                    class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">Submit to BAC</button>
        @elseif ($isDraftish)
            <button type="submit" :aria-disabled="saving.toString()" :class="{ 'opacity-70 cursor-not-allowed': saving }" name="action" value="draft"
                    class="rounded-md border px-4 py-2 text-sm font-medium hover:bg-gray-50">Save as draft</button>
            <button type="submit" :aria-disabled="saving.toString()" :class="{ 'opacity-70 cursor-not-allowed': saving }" name="action" value="created"
                    class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">Create PR</button>
        @else
            <button type="submit" :aria-disabled="saving.toString()" :class="{ 'opacity-70 cursor-not-allowed': saving }" name="action" value="draft"
                    class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">Save changes</button>
        @endif
        <span x-show="saving" x-cloak role="status" class="text-sm text-gray-500">Saving…</span>
        <a data-document-cancel href="{{ $pr ? \App\Support\DocumentNavigation::url($pr) : route('purchase-requests.index') }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
    </div>
</form>
<x-discard-dialog />


<script>
    function itemsEditor(initial) {
        let counter = 0;
        const make = (r = {}) => ({
            key: counter++,
            id: r.id ?? '',
            line_type: r.line_type ?? 'item',
            stock_no: r.stock_no ?? '',
            unit: r.unit ?? '',
            description: r.description ?? '',
            quantity: r.quantity ?? '',
            unit_cost: r.unit_cost ?? '',
        });

        return {
            rows: (initial && initial.length ? initial : [{}]).map(make),
            add(type = 'item') { this.rows.push(make({ line_type: type })); },
            addLot() {
                this.rows.push(make({ line_type: 'lot_header' }));
                this.rows.push(make({ line_type: 'item' })); // first item under the new lot
            },
            remove(i) { this.rows.splice(i, 1); },
            amount(row) {
                if (row.line_type !== 'item') return null;
                const q = parseFloat(row.quantity), c = parseFloat(row.unit_cost);
                return isNaN(q) || isNaN(c) ? null : q * c;
            },
            get total() { return this.rows.reduce((s, r) => s + (this.amount(r) ?? 0), 0); },
            fmt(v) {
                return v === null ? '' : v.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            },
        };
    }
</script>