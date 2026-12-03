<?php

namespace App\Http\Controllers;

use App\Enums\DocStatus;
use App\Models\PurchaseRequest;
use App\Support\LotWorkflow;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $originals = PurchaseRequest::query()->where('is_group', false);
        $currentMonth = now('Asia/Singapore')->startOfMonth();
        $monthInput = $request->query('month');
        $currentPeriod = $currentMonth->format('Y-m');
        $allTime = $monthInput === 'all';
        $hasSelectedMonth = is_string($monthInput)
            && preg_match('/\A[1-9][0-9]{3}-(?:0[1-9]|1[0-2])\z/', $monthInput)
            && $monthInput <= $currentPeriod;
        $monthFilter = $allTime || $hasSelectedMonth ? ['month' => $monthInput] : [];
        $summaryMonth = $hasSelectedMonth
            ? Carbon::createFromFormat('!Y-m', $monthInput, $currentMonth->timezone)
            : $currentMonth;
        $timezone = config('app.timezone');
        $summaryStart = $summaryMonth->copy()->timezone($timezone);
        $summaryEnd = $summaryMonth->copy()->addMonth()->timezone($timezone);
        $summaryOriginals = clone $originals;
        if (! $allTime) {
            $summaryOriginals->where('created_at', '>=', $summaryStart)->where('created_at', '<', $summaryEnd);
        }

        $months = collect(range(5, 0))->map(function ($offset) use ($currentMonth, $originals, $timezone) {
            $start = $currentMonth->copy()->subMonths($offset);

            return [
                'label' => $start->format('M'),
                'period' => $start->format('F Y'),
                'count' => (clone $originals)->where('created_at', '>=', $start->copy()->timezone($timezone))
                    ->where('created_at', '<', $start->copy()->addMonth()->timezone($timezone))->count(),
            ];
        });

        $queue = collect();
        $requests = PurchaseRequest::query()->whereNull('group_id')->where('status', DocStatus::Created)
            ->with(['items.sourceItem.purchaseRequest:id,pr_no', ...LotWorkflow::RELATIONS])->lazyById();

        foreach ($requests as $pr) {
            $lots = $pr->is_group ? $pr->lots() : collect();
            if ($lots->isEmpty()) {
                foreach ($pr->rfqs->isEmpty() ? [null] : $pr->rfqs as $rfq) {
                    $next = LotWorkflow::next($pr, $rfq, $request->user());
                    if ($next) {
                        $queue->push($next + ['pr' => $pr->pr_no, 'lot' => $rfq?->lot_label ?: ($rfq ? 'RFQ '.$rfq->rfq_no : 'Purchase request')]);
                    }
                }
                continue;
            }

            foreach ($lots as $lot) {
                $rfqs = LotWorkflow::rfqsForLot($pr, $lot);
                $next = $rfqs->isEmpty()
                    ? LotWorkflow::next($pr, null, $request->user())
                    : $rfqs->map(fn ($rfq) => LotWorkflow::next($pr, $rfq, $request->user()))
                        ->filter()->sortBy([['stage', 'asc'], ['date', 'asc']])->first();
                if ($next) {
                    if ($rfqs->isEmpty()) {
                        $header = $lot['item_ids'][0];
                        $next['url'] = route('purchase-requests.show', $pr).'#lot-'.$header;
                        if ($next['action']) {
                            $next['action'][1] = route('purchase-requests.rfqs.create', ['purchase_request' => $pr, 'lot' => $header]);
                        }
                    }
                    $queue->push($next + ['pr' => $pr->pr_no, 'lot' => $lot['name']]);
                }
            }
        }

        $counts = $queue->countBy('stage');
        $summaryQueue = $allTime ? $queue : $queue->filter(fn ($entry) => $entry['date'] !== null
            && $entry['date'] >= $summaryStart && $entry['date'] < $summaryEnd);
        $selected = array_search($request->string('stage')->toString(), LotWorkflow::LABELS, true);
        $worklist = $selected === false ? $queue : $queue->where('stage', $selected);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $entries = new LengthAwarePaginator($worklist->sortBy('date')->forPage($page, 8)->values(), $worklist->count(), 8, $page, [
            'path' => route('dashboard'),
            'query' => $monthFilter + ($selected === false ? [] : ['stage' => LotWorkflow::LABELS[$selected]]),
            'fragment' => 'worklist',
        ]);

        return view('dashboard', [
            'totalPrs' => (clone $summaryOriginals)->count(),
            'requestedValue' => $summaryOriginals->sum('total_amount'),
            'counts' => $counts,
            'queueSize' => $summaryQueue->count(),
            'allTime' => $allTime,
            'summaryMonth' => $summaryMonth,
            'currentPeriod' => $currentPeriod,
            'monthFilter' => $monthFilter,
            'months' => $months,
            'stages' => LotWorkflow::LABELS,
            'selected' => $selected,
            'worklist' => $entries,
            'worklistSize' => $worklist->count(),
        ]);
    }
}
