@php
    $user = auth()->user();
    $isEndUser = $user->isEndUser();
    $canWrite = $user->hasRole(\App\Enums\Role::Bac, \App\Enums\Role::Admin);
    $isCreatedPr = $pr->status === \App\Enums\DocStatus::Created;
    $canEditPr = $user->can('update', $pr);
    $canCreateRfq = $canWrite && $isCreatedPr && ! $pr->group_id && filled($pr->pr_no);
    $cov = $pr->coverage();
    $statusHelp = match ($pr->status) {
        \App\Enums\DocStatus::Draft => 'This is a draft. Submit it to BAC when it is ready.',
        \App\Enums\DocStatus::Submitted => 'Waiting for BAC to review.',
        \App\Enums\DocStatus::Created => 'Accepted by BAC. Editing is locked until BAC allows it.',
        \App\Enums\DocStatus::Reopened => 'BAC allowed editing. Update the PR and submit it again.',
    };
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-2xl font-bold text-gray-900 leading-tight">{{ (! $isEndUser && filled($pr->pr_no)) ? 'PR '.$pr->pr_no : $pr->label() }}</h2>
            <a href="{{ route('purchase-requests.index', $list) }}" class="text-sm text-gray-600 hover:underline">Back to purchase requests</a>
        </div>
    </x-slot>
    <style>
        #documents-heading, [id^="rfq-"], [id^="lot-"] { scroll-margin-top: 1rem; }
        .pr-document-actions { display: grid; grid-template-columns: 8rem minmax(0, 1fr); align-items: center; gap: .75rem; width: 21rem; max-width: 100%; }
        .pr-document-actions > a[target] { width: 100%; }
        .pr-document-actions > a:not([target]) { justify-self: start; }
        .pr-document-actions > :only-child:not([target]) { grid-column: 2; }
        .pr-document-actions > span { line-height: 1.4; }
        @media (max-width: 639px) { .pr-document-actions { width: 100%; grid-template-columns: 7.5rem minmax(0, 1fr); } }
    </style>
    <div class="py-8">
        <div class="max-w-5xl mx-auto px-6 sm:px-10 space-y-6">
            @if (session('status') && ! session('document_anchor'))
                <div role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif
            @if ($pr->status === \App\Enums\DocStatus::Reopened && $pr->reopen_note)
                <div class="rounded-md bg-amber-50 p-4 text-sm text-amber-800">
                    <p class="font-medium">BAC asked for changes</p>
                    <p class="mt-1 whitespace-pre-line">{{ $pr->reopen_note }}</p>
                </div>
            @endif
            @if ($pr->group && ! $isEndUser)
                <div class="rounded-md bg-amber-50 p-4 text-sm text-amber-800">
                    Part of group PR <a href="{{ route('purchase-requests.show', $pr->group) }}" class="font-medium underline">{{ $pr->group->pr_no }}</a>.
                    Edits made here do not update the group PR's copy of the items. Open the group overview for its RFQs and TWG reports.
                </div>
            @endif

            {{-- Status and review actions --}}
            <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 sm:p-8" aria-labelledby="status-heading">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 id="status-heading" class="text-lg font-semibold text-gray-900">Status</h3>
                    <x-status-chip :status="$pr->status->value" :label="$isEndUser && $isCreatedPr ? 'Accepted' : null" />
                </div>

                @if ($isEndUser)
                    <p class="mt-3 text-sm text-gray-600">{{ $statusHelp }}</p>
                @endif

                @if ($pr->status === \App\Enums\DocStatus::Draft)
                    @can('submit', $pr)
                        <form method="POST" action="{{ route('purchase-requests.submit', $pr) }}" class="mt-4">
                            @csrf
                            <button class="rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Submit to BAC</button>
                        </form>
                    @endcan
                @endif

                @if ($canWrite)
                    <div class="mt-5 space-y-5 border-t border-gray-200 pt-5">
                        @if ($changes)
                            @include('purchase-requests._changes', ['changes' => $changes, 'pr' => $pr])
                        @endif

                        @if (! $pr->is_group && $pr->status === \App\Enums\DocStatus::Submitted)
                            <form method="POST" action="{{ route('purchase-requests.accept', $pr) }}">
                                @csrf
                                <button class="rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Accept</button>
                            </form>
                        @endif

                        @if (! $pr->is_group && in_array($pr->status, [\App\Enums\DocStatus::Submitted, \App\Enums\DocStatus::Created], true))
                            @if ($pr->status === \App\Enums\DocStatus::Submitted)
                                <div class="flex items-center gap-3 text-xs uppercase tracking-wide text-gray-400">
                                    <span class="h-px flex-1 bg-gray-200"></span> or <span class="h-px flex-1 bg-gray-200"></span>
                                </div>
                            @endif
                            <form method="POST" action="{{ route('purchase-requests.reopen', $pr) }}" class="space-y-2">
                                @csrf
                                <label for="reopen_note" class="block text-sm font-medium text-gray-700">Note to end user (optional)</label>
                                <textarea id="reopen_note" name="reopen_note" rows="2" maxlength="2000" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                                <button class="rounded-md border px-4 py-2 text-sm font-medium hover:bg-gray-50">
                                    {{ $pr->status === \App\Enums\DocStatus::Submitted ? 'Send back for changes' : 'Allow editing' }}
                                </button>
                            </form>
                        @endif

                        @if (! $pr->is_group && $pr->status === \App\Enums\DocStatus::Reopened)
                            <form method="POST" action="{{ route('purchase-requests.cancel-reopen', $pr) }}" onsubmit="return confirm('Close editing for the end user?')" class="space-y-2">
                                @csrf
                                <p class="text-sm text-gray-600">The end user can edit this PR right now.</p>
                                <button class="rounded-md border border-amber-300 px-4 py-2 text-sm font-medium text-amber-800 hover:bg-amber-50">Cancel editing</button>
                            </form>
                        @endif

                        @if (! $pr->is_group && blank($pr->pr_no))
                            <p class="text-sm text-gray-500">Click Edit on the Purchase Request row and add a PR No. to start RFQs.</p>
                        @endif
                    </div>
                @endif
            </section>

            <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 sm:p-8" aria-labelledby="key-details">
                <h3 id="key-details" class="text-lg font-semibold text-gray-900">Key details</h3>
                <p class="mt-4 whitespace-pre-line text-gray-800">{{ $pr->purpose }}</p>
                <p class="mt-4 font-semibold text-gray-900">{{ $pr->office_section }} &middot; PhP {{ number_format($pr->total_amount, 2) }}</p>
                <p class="mt-2 text-sm text-gray-500">{{ $pr->pr_date->format('M d, Y') }}@if ($pr->is_group) &middot; Group PR @endif</p>
                <details class="mt-5 border-t border-gray-200 pt-4">
                    <summary class="cursor-pointer rounded-md py-2 font-semibold text-gray-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-800">PR details and items</summary>
                <div class="py-4">
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3 text-sm">
                        @if (filled($pr->title))
                            <div class="sm:col-span-3"><dt class="text-gray-500">Short title</dt><dd>{{ $pr->title }}</dd></div>
                        @endif
                        <div><dt class="text-gray-500">PR Date</dt><dd>{{ $pr->pr_date->format('M d, Y') }}</dd></div>
                        <div><dt class="text-gray-500">Entity</dt><dd>{{ $pr->entity_name }}</dd></div>
                        <div><dt class="text-gray-500">Fund Cluster</dt><dd>{{ $pr->fund_cluster ?: '—' }}</dd></div>
                        <div><dt class="text-gray-500">Office / Section</dt><dd>{{ $pr->office_section }}</dd></div>
                        <div><dt class="text-gray-500">Responsibility Center Code</dt><dd>{{ $pr->responsibility_center_code ?: '—' }}</dd></div>
                        <div><dt class="text-gray-500">End User</dt><dd>{{ $pr->end_user ?: '—' }}</dd></div>
                        @foreach (\App\Models\PurchaseRequest::SIGNATORY_ROLES as $role => $label)
                            <div>
                                <dt class="text-gray-500">{{ $label }}</dt>
                                <dd>
                                    {{ $pr->{$role} ?: '—' }}
                                    @if ($signedAt = $pr->{$role.'_signed_at'})
                                        <time class="block text-gray-600" datetime="{{ $signedAt->format('Y-m-d\TH:i') }}+08:00">{{ $signedAt->format('M j, Y g:i A') }} PHT</time>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                        <div class="sm:col-span-3"><dt class="text-gray-500">Purpose</dt><dd class="whitespace-pre-line">{{ $pr->purpose }}</dd></div>
                    </dl>
                </div>

                <div class="mt-2 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">Stock No.</th>
                                <th class="px-4 py-3">Unit</th>
                                <th class="px-4 py-3">Description</th>
                                <th class="px-4 py-3 text-right">Qty</th>
                                <th class="px-4 py-3 text-right">Unit Cost</th>
                                <th class="px-4 py-3 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($pr->items as $item)
                                @if ($item->line_type === \App\Enums\LineType::Item)
                                    <tr>
                                        <td class="px-4 py-2">{{ $loop->iteration }}</td>
                                        <td class="px-4 py-2">{{ $item->stock_no }}</td>
                                        <td class="px-4 py-2">{{ $item->unit }}</td>
                                        <td class="px-4 py-2 whitespace-pre-line">{{ $item->description }}</td>
                                        <td class="px-4 py-2 text-right">{{ $item->quantity !== null ? number_format($item->quantity, 2) : '' }}</td>
                                        <td class="px-4 py-2 text-right">{{ $item->unit_cost !== null ? number_format($item->unit_cost, 2) : '' }}</td>
                                        <td class="px-4 py-2 text-right">{{ $item->amount !== null ? number_format($item->amount, 2) : '' }}</td>
                                    </tr>
                                @elseif ($item->line_type === \App\Enums\LineType::LotHeader)
                                    <tr class="bg-gray-50"><td colspan="7" class="px-4 py-2 font-semibold">{{ $item->description }}</td></tr>
                                @else
                                    <tr><td></td><td colspan="6" class="px-4 py-2 italic text-gray-600">{{ $item->description }}</td></tr>
                                @endif
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-gray-50 font-semibold">
                                <td colspan="6" class="px-4 py-3 text-right">Total</td>
                                <td class="px-4 py-3 text-right">{{ number_format($pr->total_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                </details>
            </section>
            <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 sm:p-8" aria-labelledby="documents-heading">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 id="documents-heading" class="text-lg font-semibold text-gray-900">Documents</h3>
                    @if ($canViewLogs)
                        <x-document-action :href="\App\Support\DocumentNavigation::logsUrl($pr, $list)">View logs</x-document-action>
                    @endif
                </div>
                @if (session('status') && session('document_anchor') === 'documents-heading')
                    <x-document-save-status />
                @endif
                <div class="mt-4 flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 py-5">
                    <div class="flex flex-wrap items-center gap-2"><h4 class="font-semibold text-gray-900">Purchase Request</h4><x-status-chip :status="$pr->status->value" :label="$isEndUser && $isCreatedPr ? 'Accepted' : null" /></div>
                    <div class="pr-document-actions">
                        <x-document-action :href="route('purchase-requests.print', $pr)" preview label="Preview purchase request">Preview</x-document-action>
                        @if ($canEditPr)
                            <x-document-action :href="route('purchase-requests.edit', $pr)">{{ $pr->status === \App\Enums\DocStatus::Draft ? 'Continue draft' : 'Edit' }}</x-document-action>
                        @elseif ($isEndUser)
                            <span class="text-sm text-gray-500">{{ $pr->status === \App\Enums\DocStatus::Submitted ? 'Waiting for BAC' : 'Locked until BAC allows editing' }}</span>
                        @else
                            <span class="text-sm text-gray-500">Read-only</span>
                        @endif
                    </div>
                </div>
                @unless ($isEndUser || $pr->group_id)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 py-4">
                        <div>
                            <h4 class="font-semibold text-gray-900">Lot documents</h4>
                            <p class="mt-1 text-sm text-gray-500">Coverage: {{ $cov['covered'] }} of {{ $cov['total'] }} PR items are on an RFQ.</p>
                            @if ($canWrite && $isCreatedPr && blank($pr->pr_no))
                                <p class="mt-1 text-sm text-amber-700">Click Edit on the Purchase Request row and add a PR No. to start RFQs.</p>
                            @endif
                        </div>
                        @if ($canCreateRfq && $pr->rfqs->isNotEmpty())
                            <x-document-action :href="route('purchase-requests.rfqs.create', $pr)">New RFQ</x-document-action>
                        @endif
                    </div>
                    @foreach ($pr->rfqs as $rfq)
                        @include('purchase-requests._rfq-documents', ['rfq' => $rfq])
                    @endforeach
                    @if ($pr->is_group)
                        @foreach ($pr->lots() as $lot)
                            @if (\App\Support\LotWorkflow::rfqsForLot($pr, $lot)->isEmpty())
                                <div id="lot-{{ $lot['item_ids'][0] }}" class="flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 py-5">
                                    <div><h5 class="font-semibold text-gray-900">{{ $lot['name'] }}</h5>
                                        @include('purchase-requests._lot-workflow', ['rfq' => null, 'next' => \App\Support\LotWorkflow::next($pr, null, auth()->user())])
                                    </div>
                                    @if ($canCreateRfq)<x-document-action :href="route('purchase-requests.rfqs.create', ['purchase_request' => $pr, 'lot' => $lot['item_ids'][0]])" primary>Create RFQ</x-document-action>@endif
                                </div>
                            @endif
                        @endforeach
                    @elseif ($pr->rfqs->isEmpty())
                        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 py-5">
                            <div>
                                <h5 class="font-semibold text-gray-900">Request for Quotation</h5>
                                @unless ($isCreatedPr)<p class="mt-1 text-sm text-gray-500">Accept this PR before starting an RFQ.</p>@endunless
                                @include('purchase-requests._lot-workflow', ['rfq' => null, 'next' => \App\Support\LotWorkflow::next($pr, null, auth()->user())])
                            </div>
                            @if ($canCreateRfq)<x-document-action :href="route('purchase-requests.rfqs.create', $pr)" primary>Create RFQ</x-document-action>@endif
                        </div>
                    @endif
                @endunless
            </section>
            @if ($pr->is_group && ! $isEndUser)
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-gray-800">PRs in this group</h3>
                        @if ($canWrite && $pr->rfqs()->withTrashed()->doesntExist())
                            <form method="POST" action="{{ route('group-purchase-requests.destroy', $pr) }}" onsubmit="return confirm('Ungroup? The group PR will be deleted and its PRs become solo again.')">
                                @csrf @method('DELETE')
                                <button class="text-sm text-red-600 hover:underline">Ungroup</button>
                            </form>
                        @endif
                    </div>
                    <ul class="mt-3 divide-y text-sm">
                        @foreach ($pr->members as $m)
                            <li class="flex justify-between py-2">
                                <a href="{{ route('purchase-requests.show', $m) }}" class="text-indigo-600 hover:underline">{{ $m->pr_no }}</a>
                                <span class="text-gray-600">{{ \Illuminate\Support\Str::limit($m->purpose, 70) }}</span>
                                <span>{{ number_format($m->total_amount, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif


            @can('delete', $pr)
                <form method="POST" action="{{ route('purchase-requests.destroy', $pr) }}" onsubmit="return confirm('Delete this draft?')">
                    @csrf @method('DELETE')
                    <button class="rounded-md border border-red-300 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">Delete draft</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>