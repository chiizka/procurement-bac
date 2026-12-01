<?php

namespace App\Support;

use App\Enums\DocStatus;
use App\Enums\Role;
use App\Models\JobOrder;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Support\Collection;

class LotWorkflow
{
    public const LABELS = ['RFQ', 'TWG', 'Abstract', 'PO/JO'];

    public const RELATIONS = [
        'rfqs.items',
        'rfqs.twgReport.abstractOfQuotation.purchaseOrder',
        'rfqs.twgReport.abstractOfQuotation.jobOrder',
    ];

    public static function rfqsForLot(PurchaseRequest $pr, array $lot): Collection
    {
        return $pr->rfqs->filter(fn ($rfq) => $rfq->items->contains(
            fn ($item) => in_array($item->pr_item_id, $lot['item_ids'])
        ));
    }

    public static function documents(?Rfq $rfq): array
    {
        $twg = $rfq?->twgReport;
        $abstract = $twg?->abstractOfQuotation;

        return [$rfq, $twg, $abstract, $abstract?->purchaseOrder ?? $abstract?->jobOrder];
    }

    public static function next(PurchaseRequest $pr, ?Rfq $rfq, User $user): ?array
    {
        if ($pr->status !== DocStatus::Created || $pr->group_id) {
            return null;
        }

        [$rfq, $twg, $abstract, $order] = $documents = self::documents($rfq);
        $stage = collect($documents)->search(fn ($doc) => $doc?->status !== DocStatus::Created);
        if ($stage === false || ($stage === 3 && $abstract->recommendation !== 'award')) {
            return null;
        }

        $canWrite = $user->hasRole(Role::Bac, Role::Admin);
        $action = match ($stage) {
            0 => $canWrite ? ($rfq
                ? ['Continue RFQ draft', route('rfqs.edit', $rfq)]
                : ['Create RFQ', route('purchase-requests.rfqs.create', $pr)]) : null,
            1 => $canWrite ? ($twg
                ? ['Continue TWG draft', route('twg-reports.edit', $twg)]
                : ['Create TWG', route('rfqs.twg-reports.create', $rfq)]) : null,
            2 => $canWrite ? ($abstract
                ? ['Continue Abstract draft', route('abstracts.edit', $abstract)]
                : ['Create Abstract', route('twg-reports.abstracts.create', $twg)]) : null,
            3 => self::orderAction($order, $user),
        };

        return [
            'stage' => $stage,
            'action' => $action,
            'url' => DocumentNavigation::url($rfq ?? $pr),
            'date' => ($stage === 0 ? $pr : $documents[$stage - 1])->created_at,
        ];
    }

    private static function orderAction($order, User $user): ?array
    {
        if (! $order) {
            // The lot's Documents section lets procurement select goods or services.
            return null;
        }
        if (! $user->hasRole(Role::Procurement, Role::Admin) || ! $order->isViewableBy($user)) {
            return null;
        }

        return $order instanceof JobOrder
            ? ['Continue JO draft', route('job-orders.edit', $order)]
            : ['Continue PO draft', route('purchase-orders.edit', $order)];
    }
}
