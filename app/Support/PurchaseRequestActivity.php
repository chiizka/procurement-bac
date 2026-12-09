<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\AbstractOfQuotation;
use App\Models\ActivityLog;
use App\Models\DocumentEditLog;
use App\Models\JobOrder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\TwgReport;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PurchaseRequestActivity
{
    public const DOCUMENTS = [
        PurchaseRequest::class => 'Purchase Request',
        Rfq::class => 'RFQ',
        TwgReport::class => 'TWG Report',
        AbstractOfQuotation::class => 'Abstract',
        PurchaseOrder::class => 'Purchase Order',
        JobOrder::class => 'Job Order',
    ];

    public static function canView(?User $user): bool
    {
        return $user?->hasRole(Role::Bac, Role::Procurement, Role::Admin) ?? false;
    }

    public static function latestForList(Collection $requests, Collection $lotsByRequest): array
    {
        $events = self::eventsFor($requests->pluck('id')->all())->groupBy('list_pr_id');

        return $requests->mapWithKeys(function (PurchaseRequest $pr) use ($events, $lotsByRequest) {
            $history = $events->get($pr->id, collect());
            $lots = $lotsByRequest->get($pr->id, collect())->mapWithKeys(function (array $lot) use ($history) {
                $event = $history->first(fn (array $event) =>
                    array_intersect($event['pr_item_ids'], $lot['item_ids']) !== [] || isset($lot['prs'][$event['pr_id']])
                );

                return [$lot['item_ids'][0] => $event];
            })->all();

            return [$pr->id => ['request' => $lots === [] ? $history->first() : null, 'lots' => $lots]];
        })->all();
    }

    public static function eventsFor(array $requestIds, ?string $type = null): Collection
    {
        if ($requestIds === []) {
            return collect();
        }

        $requests = PurchaseRequest::withTrashed()
            ->where(fn ($query) => $query->whereIntegerInRaw('id', $requestIds)->orWhereIntegerInRaw('group_id', $requestIds))
            ->get(['id', 'group_id', 'pr_no']);
        $listIds = $requests->mapWithKeys(fn (PurchaseRequest $pr) => [
            $pr->id => in_array($pr->id, $requestIds, true) ? $pr->id : $pr->group_id,
        ]);
        $documents = [];
        foreach ($requests as $pr) {
            $documents[PurchaseRequest::class][$pr->id] = [$pr->id, [], $pr->logLabel()];
        }

        $rfqs = Rfq::withTrashed()->whereIntegerInRaw('purchase_request_id', $listIds->keys())
            ->with(['items:id,rfq_id,pr_item_id', 'twgReport.abstractOfQuotation.purchaseOrder', 'twgReport.abstractOfQuotation.jobOrder'])->get();
        foreach ($rfqs as $rfq) {
            $abstract = $rfq->twgReport?->abstractOfQuotation;
            $itemIds = $rfq->items->pluck('pr_item_id')->filter()->all();
            foreach (array_filter([$rfq, $rfq->twgReport, $abstract, $abstract?->purchaseOrder, $abstract?->jobOrder]) as $document) {
                $documents[$document::class][$document->id] = [$rfq->purchase_request_id, $itemIds, $document->logLabel()];
            }
        }

        if ($type !== null) {
            $documents = array_intersect_key($documents, [$type => true]);
        }

        $activityQuery = ActivityLog::with('user:id,name')
            ->whereIn('subject_type', array_keys(self::DOCUMENTS))
            ->when($type, fn ($query) => $query->where('subject_type', $type))
            ->where(function ($query) use ($listIds, $documents) {
                $query->whereIntegerInRaw('purchase_request_id', $listIds->keys());
                // Older activity rows can lack a PR ID even when their subject is still linked.
                foreach ($documents as $class => $subjects) {
                    $query->orWhere(fn ($subject) => $subject->whereNull('purchase_request_id')
                        ->where('subject_type', $class)->whereIntegerInRaw('subject_id', array_keys($subjects)));
                }
            });
        if (in_array($activityQuery->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            // MySQL displays the DB-generated TIMESTAMP in its session zone. The edit log
            // instead stores the application clock's UTC string explicitly.
            $activityQuery->select('activity_logs.*')->selectRaw('UNIX_TIMESTAMP(created_at) AS created_epoch');
        }

        $activity = $activityQuery->get();
        foreach ($activity as $log) {
            if ($log->created_epoch !== null) {
                $log->created_at = Carbon::createFromTimestampUTC($log->created_epoch);
            }
            $documents[$log->subject_type][$log->subject_id] ??= [$log->purchase_request_id, [], $log->subject_label];
        }

        if ($documents === []) {
            return collect();
        }

        $details = DocumentEditLog::query()->where(function ($query) use ($documents) {
            foreach ($documents as $class => $subjects) {
                $query->orWhere(fn ($subject) => $subject->where('document_type', $class)
                    ->whereIntegerInRaw('document_id', array_keys($subjects)));
            }
        })->get();

        $activityBySave = $activity->where('action', 'updated')->whereNotNull('user_id')
            ->groupBy(fn ($log) => self::saveKey($log->subject_type, $log->subject_id, $log));
        $detailsBySave = $details->whereNotNull('user_id')
            ->groupBy(fn ($log) => self::saveKey($log->document_type, $log->document_id, $log));
        $merged = [];
        $events = $details->map(function (DocumentEditLog $log) use ($documents, $activityBySave, $detailsBySave, $listIds, &$merged) {
            $key = self::saveKey($log->document_type, $log->document_id, $log);
            $matches = $activityBySave->get($key);
            $match = $matches?->count() === 1 && $detailsBySave->get($key)?->count() === 1 ? $matches->first() : null;
            $changes = $log->changes;

            // Keep independent events when multiple saves share a timestamp or the recorded diffs disagree.
            if ($match && self::sameChanges($match, $log)) {
                $merged[$match->id] = true;
                $changes += self::activityChanges($match);
            } else {
                $match = null;
            }

            [$prId, $itemIds, $label] = $documents[$log->document_type][$log->document_id];

            return [
                'pr_id' => $prId, 'list_pr_id' => $listIds[$prId], 'pr_item_ids' => $itemIds,
                'document' => self::DOCUMENTS[$log->document_type], 'label' => $match?->subject_label ?? $label,
                'action' => 'Updated', 'actor' => $log->editor_name, 'time' => $log->created_at,
                'changes' => $changes, 'ip' => $match?->ip_address, 'id' => $match?->id ?? $log->id,
                'source_order' => $match ? 0 : 1,
            ];
        });
        foreach ($activity as $log) {
            if (isset($merged[$log->id])) {
                continue;
            }

            [$prId, $itemIds, $label] = $documents[$log->subject_type][$log->subject_id];
            $events->push([
                'pr_id' => $prId, 'list_pr_id' => $listIds[$prId], 'pr_item_ids' => $itemIds,
                'document' => self::DOCUMENTS[$log->subject_type], 'label' => $log->subject_label ?? $label,
                'action' => ucfirst($log->action), 'actor' => $log->user?->name, 'time' => $log->created_at,
                'changes' => self::activityChanges($log), 'ip' => $log->ip_address, 'id' => $log->id, 'source_order' => 0,
            ]);
        }

        return $events->sortBy([['time', 'desc'], ['source_order', 'desc'], ['id', 'desc']])->values();
    }

    private static function saveKey(string $type, int $subjectId, ActivityLog|DocumentEditLog $log): string
    {
        return implode('|', [$type, $subjectId, $log->user_id, $log->created_at->getTimestamp()]);
    }

    private static function activityChanges(ActivityLog $log): array
    {
        return array_map(fn ($values) => ['before' => $values[0], 'after' => $values[1]], $log->changes ?? []);
    }

    private static function sameChanges(ActivityLog $activity, DocumentEditLog $details): bool
    {
        $matches = array_intersect_key(self::activityChanges($activity), $details->changes);

        return $matches !== [] && $matches == array_intersect_key($details->changes, $matches);
    }
}
