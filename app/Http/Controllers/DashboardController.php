<?php

namespace App\Http\Controllers;

use App\Enums\DocStatus;
use App\Enums\Role;
use App\Models\AbstractOfQuotation;
use App\Models\ActivityLog;
use App\Models\DocumentEditLog;
use App\Models\JobOrder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\LotWorkflow;
use App\Support\PurchaseRequestActivity;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $today = CarbonImmutable::now('Asia/Manila');
        $currentMonth = $today->startOfMonth();
        $monthInput = $request->string('month')->toString();
        $month = null;
        if (preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $monthInput) && $monthInput <= $currentMonth->format('Y-m')) {
            $month = CarbonImmutable::createFromFormat('!Y-m', $monthInput, 'Asia/Manila');
        }

        $period = $month ? ['month' => $month->format('Y-m')] : [];
        $workFilter = $request->string('stage')->toString();
        $originals = PurchaseRequest::query()->where('is_group', false)
            ->when($user->isEndUser(), fn ($query) => $query->where('created_by', $user->id));
        $procurement = $user->hasRole(Role::Procurement);
        $bySubmission = $user->hasRole(Role::Bac, Role::EndUser);
        $orders = [PurchaseOrder::query(), JobOrder::query()];
        $sources = $procurement ? $orders : [$originals];
        $dateField = $bySubmission ? 'submitted_at' : 'created_at';

        $inPeriod = static function ($query, ?CarbonImmutable $start) use ($dateField) {
            $query = (clone $query)->whereNotNull($dateField);
            if ($start) {
                $query->where($dateField, '>=', $start->utc())
                    ->where($dateField, '<', $start->addMonth()->utc());
            }

            return $query;
        };
        $countFor = fn (?CarbonImmutable $start) => array_sum(array_map(
            fn ($query) => $inPeriod($query, $start)->count(), $sources,
        ));
        $trendTitle = match ($user->role) {
            Role::Bac => 'PR submissions received',
            Role::EndUser => 'My requests submitted',
            Role::Procurement => 'Orders created',
            default => 'PRs created',
        };
        $trendEnd = $month ?? $currentMonth;
        $months = collect(range(5, 0))->map(function ($offset) use ($trendEnd, $countFor) {
            $start = $trendEnd->subMonths($offset);

            return ['label' => $start->format('M'), 'period' => $start->format('F Y'), 'count' => $countFor($start)];
        });

        $reviews = collect();
        $stages = LotWorkflow::LABELS;
        if ($user->isEndUser()) {
            $stages = ['Draft', 'Submitted', 'Accepted', 'Reopened'];
            $states = [DocStatus::Draft, DocStatus::Submitted, DocStatus::Created, DocStatus::Reopened];
            $stateIndex = collect($states)->mapWithKeys(fn (DocStatus $state, int $index) => [$state->value => $index]);
            $counts = (clone $originals)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->get()
                ->mapWithKeys(fn ($row) => [$stateIndex[$row->status->value] => $row->total]);
            $requests = $originals->get();
            $queue = $requests->map(function (PurchaseRequest $pr) use ($stateIndex, $user) {
                $url = route('purchase-requests.show', $pr);
                $canEdit = $user->can('update', $pr);

                return [
                    'stage' => $stateIndex[$pr->status->value], 'pr' => $pr->label(), 'lot' => null,
                    'date' => $pr->updated_at, 'url' => $url,
                    'action' => $canEdit ? [
                        $pr->status === DocStatus::Draft ? 'Continue draft' : 'Update PR',
                        route('purchase-requests.edit', $pr),
                    ] : null,
                ];
            });
        } else {
            $queue = $this->lotQueue($request);
            $counts = $queue->countBy('stage');
            $requests = collect();
            if ($user->hasRole(Role::Bac, Role::Admin)) {
                $reviews = (clone $originals)->where('status', DocStatus::Submitted)->get()
                    ->map(fn (PurchaseRequest $pr) => [
                        'stage' => 4, 'pr' => $pr->label(), 'lot' => null,
                        'url' => route('purchase-requests.show', $pr),
                        'date' => $pr->submitted_at ?? $pr->created_at, 'action' => null,
                    ]);
            }
        }

        $queueSize = $queue->count();
        $waitingForOrders = $queue->where('stage', 3);
        $drafts = $procurement ? $waitingForOrders->whereNotNull('action')->count() : 0;
        $stageLinks = array_keys($stages);
        $worklist = $reviews->concat($queue);
        if ($user->hasRole(Role::Bac)) {
            $stageLinks = [0, 1, 2];
            $worklist = $reviews->concat($queue->whereIn('stage', $stageLinks));
        } elseif ($procurement) {
            $stageLinks = [3];
            $worklist = $waitingForOrders;
        } elseif ($user->isEndUser()) {
            $worklist = $queue->where('stage', '!=', 2);
        }

        $selected = array_search($workFilter, $stages, true);
        if ($workFilter === 'Review' && $user->hasRole(Role::Admin, Role::Bac)) {
            $worklist = $reviews;
        } elseif ($selected !== false) {
            $worklist = $queue->where('stage', $selected);
        } elseif ($workFilter === 'Order drafts' && $procurement) {
            $worklist = $waitingForOrders->whereNotNull('action');
        } else {
            $workFilter = '';
        }

        $totalPrs = $bySubmission ? (clone $originals)->count() : $inPeriod($originals, $month)->count();
        $requestedValue = $user->hasRole(Role::Admin) ? $inPeriod($originals, $month)->sum('total_amount') : 0;
        $periodLabel = $month ? 'Selected month' : 'All time';
        $periodDetail = $month?->format('F Y') ?? 'Across all recorded months';
        if ($month && $month->equalTo($currentMonth)) {
            $periodDetail .= ' through '.$today->format('M j');
        }
        $metrics = match ($user->role) {
            Role::Bac => [
                [$countFor($month), $trendTitle, $periodLabel, $periodDetail],
                [$reviews->count(), 'PRs awaiting review', 'Open now', 'Submitted PRs pending review'],
                [$queue->whereIn('stage', [0, 1, 2])->count(), 'Lots awaiting BAC documents', 'Open now', 'RFQ, TWG and Abstract'],
            ],
            Role::Procurement => [
                [$countFor($month), $trendTitle, $periodLabel, $periodDetail],
                [$waitingForOrders->count(), 'Lots awaiting PO / JO', 'Open now', 'Awarded lots only'],
                [$drafts, 'Order drafts', 'Open now', 'Open PO and JO drafts'],
            ],
            Role::EndUser => [
                [$countFor($month), $trendTitle, $periodLabel, $periodDetail],
                [$counts->get(0, 0) + $counts->get(3, 0), 'Need your action', 'Open now', 'Drafts and reopened requests'],
                [$counts->get(1, 0), 'Waiting for BAC', 'Open now', 'Submitted for review'],
            ],
            default => [
                [$totalPrs, $trendTitle, $periodLabel, $periodDetail],
                [$queueSize, 'Lots awaiting action', 'Open now', 'Across four document stages'],
                ['₱'.number_format($requestedValue, 2), 'Requested value', $periodLabel, 'Original purchase requests'],
            ],
        };

        $worklistSize = $worklist->count();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $worklist = new LengthAwarePaginator(
            ($user->isEndUser() ? $worklist->sortByDesc('date') : $worklist->sortBy('date'))->forPage($page, 8)->values(),
            $worklistSize, 8, $page, [
                'path' => route('dashboard'),
                'query' => $period + ($workFilter !== '' ? ['stage' => $workFilter] : []),
                'fragment' => 'worklist',
            ],
        );

        return view('dashboard', compact(
            'user', 'month', 'currentMonth', 'period', 'metrics', 'months', 'trendTitle',
            'stages', 'stageLinks', 'counts', 'workFilter', 'worklist', 'worklistSize',
            'totalPrs', 'requestedValue', 'queueSize', 'waitingForOrders', 'drafts',
        ) + ['activity' => $this->recentActivity($user, $requests)]);
    }

    private function lotQueue(Request $request): Collection
    {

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


        return $queue;
    }

    private function recentActivity(User $user, Collection $requests): Collection
    {
        if ($user->isEndUser()) {
            $owned = $requests->keyBy('id');
            $labels = ['submitted' => 'Request submitted', 'created' => 'Request accepted', 'reopened' => 'Request reopened'];
            return DocumentEditLog::query()->where('document_type', PurchaseRequest::class)
                ->whereIntegerInRaw('document_id', $owned->keys())
                ->whereIn('changes->status->after', array_keys($labels))
                ->latest('created_at')->latest('id')->limit(3)->get()
                ->map(fn ($event) => [
                    'action' => $labels[$event->changes['status']['after']],
                    'subject' => $owned[$event->document_id]->label(),
                    'actor' => (int) $event->user_id === $user->id ? 'You' : 'BAC reviewer',
                    'date' => $event->created_at,
                ]);
        }

        $types = array_keys(PurchaseRequestActivity::DOCUMENTS);
        if ($user->hasRole(Role::Procurement)) {
            $types = [AbstractOfQuotation::class, PurchaseOrder::class, JobOrder::class];
        } elseif ($user->hasRole(Role::Bac)) {
            $types = array_diff($types, [PurchaseOrder::class, JobOrder::class]);
        }
        $query = ActivityLog::with('user:id,name')->whereIn('subject_type', $types);
        if (in_array($query->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $query->select('activity_logs.*')->selectRaw('UNIX_TIMESTAMP(created_at) AS created_epoch');
        }

        return $query->latest('created_at')->latest('id')->limit(3)->get()->map(fn (ActivityLog $event) => [
            'action' => $event->document.' '.($event->action === 'updated' ? 'edited' : $event->action),
            'subject' => $event->subject_label,
            'actor' => $event->user?->name ?? 'Unknown user',
            'date' => $event->created_epoch !== null ? CarbonImmutable::createFromTimestampUTC($event->created_epoch) : $event->created_at,
        ]);
    }
}
