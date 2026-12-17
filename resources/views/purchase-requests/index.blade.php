@php $isEndUser = auth()->user()->isEndUser(); @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-2xl font-bold text-gray-900 leading-tight">Purchase Requests</h2>
            @if (auth()->user()->hasRole(\App\Enums\Role::Bac, \App\Enums\Role::Admin, \App\Enums\Role::EndUser))
                <div class="flex items-center gap-2">
                    <a href="{{ route('purchase-requests.create') }}" class="rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">New PR</a>
                    @unless ($isEndUser)
                        <a href="{{ route('group-purchase-requests.create') }}" class="rounded-md border px-4 py-2 text-sm font-medium hover:bg-gray-50">Group PRs</a>
                        <a href="{{ route('purchase-requests.review') }}"
                        class="inline-flex items-center gap-2 rounded-md border px-4 py-2 text-sm font-medium hover:bg-gray-50
                                {{ $reviewCount ? 'border-indigo-300 bg-indigo-50 text-indigo-700' : '' }}">
                            For review
                            @if ($reviewCount)
                                <span class="rounded-full bg-indigo-600 px-2 py-0.5 text-xs font-semibold text-white">{{ $reviewCount }}</span>
                            @endif
                        </a>
                    @endunless
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-6 sm:px-10">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif
            @if ($search !== '' || $purchaseRequests->total() > 0)
                <form action="{{ route('purchase-requests.index') }}" class="mb-6 flex flex-wrap items-end gap-3">
                    <div class="w-full sm:max-w-md">
                        <label for="pr-search" class="block text-sm font-medium text-gray-700">Search purchase requests</label>
                        <input id="pr-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="{{ $isEndUser ? 'Title, purpose, or office' : 'PR number, purpose, or office' }}"
                               class="mt-1 block w-full rounded-lg border-gray-300 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <x-primary-button>Search</x-primary-button>
                    @if ($search !== '' && $purchaseRequests->isNotEmpty())
                        <a href="{{ route('purchase-requests.index') }}" class="self-center text-sm font-medium text-indigo-600 hover:underline">Clear filters</a>
                    @endif
                </form>
            @endif

            @if ($purchaseRequests->isEmpty())
                <section class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200 sm:p-10">
                    @if ($search !== '')
                        <h3 class="text-2xl font-bold text-gray-900">No matching purchase requests</h3>
                        <a href="{{ route('purchase-requests.index') }}" class="mt-6 inline-flex text-sm font-medium text-indigo-600 hover:underline">Clear filters</a>
                    @else
                    <h3 class="text-2xl font-bold text-gray-900">No purchase requests yet</h3>
                    @if (auth()->user()->hasRole(\App\Enums\Role::Bac, \App\Enums\Role::Admin, \App\Enums\Role::EndUser))
                        <a href="{{ route('purchase-requests.create') }}" class="mt-6 inline-flex rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">Create a purchase request</a>
                    @endif
                    @endif
                </section>
            @else
                @include('purchase-requests._mobile-list')

            <div class="hidden overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-gray-200 lg:block">
              <table class="min-w-full divide-y divide-gray-200 text-sm">
                  <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                      <tr>
                          <th class="px-4 py-3">{{ $isEndUser ? 'Request' : 'PR No.' }}</th>
                          <th class="px-4 py-3">PR date</th>
                          <th class="px-4 py-3">Office / Section</th>
                          <th class="px-4 py-3">Purpose</th>
                          <th class="px-4 py-3 text-right">Total</th>
                          <th class="px-4 py-3">Status</th>
                          @if ($canViewLogs)
                              <th class="px-4 py-3">Latest updates</th>
                          @endif
                          <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                      </tr>
                  </thead>
                  <tbody class="divide-y divide-gray-100">
                      @foreach ($purchaseRequests as $pr)
                          @php
                              $lots = $lotsByRequest->get($pr->id, collect());
                          @endphp
                          <tr>
                              <td class="px-4 py-3 font-medium text-gray-900">
                                  @if ($isEndUser)
                                      {{ $pr->label() }}
                                  @else
                                      {{ $pr->pr_no ?: 'No PR No. yet' }}
                                      @if ($pr->is_group)
                                          <span class="ml-2 rounded bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">Group</span>
                                      @endif
                                      @if (filled($pr->title))
                                          <span class="block text-xs font-normal text-gray-500">{{ $pr->title }}</span>
                                      @endif
                                  @endif
                              </td>
                              <td class="px-4 py-3">{{ $pr->pr_date->format('M d, Y') }}</td>
                              <td class="px-4 py-3">{{ $pr->office_section }}</td>
                              <td class="px-4 py-3">{{ \Illuminate\Support\Str::limit($pr->purpose, 60) }}</td>
                              <td class="px-4 py-3 text-right">{{ number_format($pr->total_amount, 2) }}</td>
                              <td class="px-4 py-3">
                                  <div class="flex flex-wrap items-center gap-2">
                                      @if ($isEndUser)
                                          <x-status-chip :status="$pr->status->value" :label="$pr->status === \App\Enums\DocStatus::Created ? 'Accepted' : null" />
                                      @else
                                          @include('purchase-requests._request-status')
                                      @endif
                                  </div>
                              </td>
                              @if ($canViewLogs)
                                  <td class="w-44 max-w-56 px-4 py-3">
                                      @if ($lots->isEmpty())
                                          @include('purchase-requests._latest-update', ['event' => $latestUpdates[$pr->id]['request']])
                                      @endif
                                  </td>
                              @endif
                              <td class="px-4 py-3">
                                  <div class="flex justify-end gap-1.5">
                                      <x-document-action :href="\App\Support\DocumentNavigation::url($pr, $list)"
                                          :label="$isEndUser ? 'View' : 'Documents'" icon-only color="indigo"
                                          data-pr-documents aria-haspopup="dialog">
                                          <svg aria-hidden="true" class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 12h8M8 16h6"/>
                                          </svg>
                                      </x-document-action>
                                      @can('update', $pr)
                                          <x-document-action :href="route('purchase-requests.edit', $pr)" label="Edit" icon-only color="teal">
                                              <svg aria-hidden="true" class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                  <path d="m13.5 6.5 4 4M4 20l4.5-1 11-11a2.8 2.8 0 0 0-4-4l-11 11z"/>
                                              </svg>
                                          </x-document-action>
                                      @endcan
                                      @if ($canViewLogs)
                                          <x-document-action :href="\App\Support\DocumentNavigation::logsUrl($pr, $list)" label="View logs" icon-only color="violet">
                                              <svg aria-hidden="true" class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                  <path d="M3 12a9 9 0 1 1 2.6 6.4M3 12V6m0 6h6m3-5v5l3 2"/>
                                              </svg>
                                          </x-document-action>
                                      @endif
                                  </div>
                              </td>
                          </tr>

                          {{-- Show lot activity in the indented rows. --}}
                          @foreach ($isEndUser ? [] : $lots as $lot)
                              <tr class="bg-gray-50 text-xs text-gray-700">
                                  <td class="py-2 pl-10 pr-4 font-medium">
                                      @php
                                          $lotRfqs = \App\Support\LotWorkflow::rfqsForLot($pr, $lot);
                                      @endphp
                                      @forelse ($lotRfqs as $lotRfq)
                                          <a href="{{ \App\Support\DocumentNavigation::url($lotRfq, $list) }}" class="block text-indigo-600 hover:underline">RFQ {{ $lotRfq->rfq_no }}</a>
                                      @empty
                                          <span class="text-gray-500">No RFQ yet</span>
                                      @endforelse
                                  </td>
                                  <td colspan="2"></td>
                                  <td class="px-4 py-2">{{ $lot['name'] }}</td>
                                  <td class="px-4 py-2 text-right">{{ number_format($lot['total'], 2) }}</td>
                                  <td class="px-4 py-2">
                                      <div class="flex flex-wrap items-center gap-2">
                                          @include('purchase-requests._progress', ['rfqs' => $lotRfqs])
                                      </div>
                                  </td>
                                  @if ($canViewLogs)
                                      <td class="w-44 max-w-56 px-4 py-3">
                                          @include('purchase-requests._latest-update', ['event' => $latestUpdates[$pr->id]['lots'][$lot['item_ids'][0]] ?? null])
                                      </td>
                                  @endif
                                  <td></td>
                              </tr>
                          @endforeach
                      @endforeach
                  </tbody>
              </table>
          </div>

            <div class="mt-6">{{ $purchaseRequests->links() }}</div>
            @endif
        </div>
    </div>
    @include('purchase-requests._documents-modal')
</x-app-layout>
