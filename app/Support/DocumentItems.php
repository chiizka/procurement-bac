<?php

namespace App\Support;

use App\Enums\LineType;
use App\Models\JobOrderItem;
use App\Models\PrItem;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\RfqItem;
use App\Models\TwgQuote;
use Illuminate\Validation\ValidationException;

class DocumentItems
{
    /** Update rows in place so later documents retain their item references. */
    public static function sync(PurchaseRequest|Rfq $document, array $rows): void
    {
        $existing = $document->items()->get()->keyBy('id');
        $byPosition = $existing->values();
        $kept = [];
        $total = 0;
        foreach (array_values($rows) as $i => $row) {
            // Older clients did not submit row IDs. New form rows explicitly submit a blank ID.
            $id = array_key_exists('id', $row) ? ($row['id'] ?: null) : ($byPosition[$i]->id ?? null);
            if ($id && (! $existing->has($id) || in_array((int) $id, $kept, true))) {
                throw ValidationException::withMessages(['items' => 'An item does not belong to this document or was submitted twice. Reload the form and try again.']);
            }
            $item = $id ? $existing[$id] : $document->items()->make();
            if ($item->exists && $item->line_type->value !== $row['line_type'] && self::referenced($document, [$item->id])) {
                throw ValidationException::withMessages(['items' => 'An item used by another document cannot be changed to a different row type. You can edit its details.']);
            }
            $isItem = $row['line_type'] === LineType::Item->value;
            $qty = $isItem ? ($row['quantity'] ?? null) : null;
            $cost = $isItem ? ($row['unit_cost'] ?? null) : null;
            $amount = $qty !== null && $cost !== null ? round($qty * $cost, 2) : null;
            $attributes = [
                'sort_order' => $i + 1, 'line_type' => $row['line_type'],
                'stock_no' => $row['stock_no'] ?? null, 'unit' => $row['unit'] ?? null,
                'description' => $row['description'], 'quantity' => $qty, 'unit_cost' => $cost, 'amount' => $amount,
            ];
            if ($document instanceof Rfq) {
                $attributes['pr_item_id'] = $row['pr_item_id'] ?? $item->pr_item_id;
            }
            $item->fill($attributes)->save();
            $kept[] = (int) $item->id;
            $total += $amount ?? 0;
        }
        $removed = $existing->keys()->diff($kept)->all();
        if ($removed && self::referenced($document, $removed)) {
            throw ValidationException::withMessages(['items' => 'An item used by another document cannot be removed. Keep the item and edit its details instead.']);
        }
        $document->items()->whereIn('id', $removed)->delete();
        $document->update(['total_amount' => $total]);
    }

    private static function referenced(PurchaseRequest|Rfq $document, array $ids): bool
    {
        if ($document instanceof PurchaseRequest) {
            return RfqItem::whereIn('pr_item_id', $ids)->exists() || PrItem::whereIn('source_item_id', $ids)->exists();
        }
        return TwgQuote::whereIn('rfq_item_id', $ids)->exists()
            || PurchaseOrderItem::whereIn('rfq_item_id', $ids)->exists()
            || JobOrderItem::whereIn('rfq_item_id', $ids)->exists();
    }
}
