<?php

namespace App\Support;

use App\Models\PurchaseRequest;

/**
 * Before/after comparison for a PR.
 *
 * snapshot() freezes the PR's header and items (BAC does this when it clicks "Allow editing").
 * diff() compares that frozen copy with the PR as it is now. Items are matched by id,
 * which stays the same across edits.
 */
class PrChanges
{
    private const HEADER = [
        'title' => 'Short title',
        'pr_date' => 'PR date',
        'entity_name' => 'Entity',
        'fund_cluster' => 'Fund cluster',
        'office_section' => 'Office / Section',
        'responsibility_center_code' => 'Responsibility center code',
        'purpose' => 'Purpose',
        'end_user' => 'End user',
        'requested_by' => 'Requested by',
        'requested_by_position' => 'Requested by (position)',
        'certified_funds_available' => 'Certified funds available',
        'certified_funds_available_position' => 'Certified funds available (position)',
        'approved_by' => 'Approved by',
        'approved_by_position' => 'Approved by (position)',
        'requested_by_signed_at' => 'Requested by (date signed)',
        'certified_funds_available_signed_at' => 'Certified funds (date signed)',
        'approved_by_signed_at' => 'Approved by (date signed)',
    ];

    private const ITEM = [
        'line_type' => 'Type',
        'stock_no' => 'Stock no.',
        'unit' => 'Unit',
        'description' => 'Description',
        'quantity' => 'Qty',
        'unit_cost' => 'Unit cost',
    ];

    public static function snapshot(PurchaseRequest $pr): array
    {
        $pr->loadMissing('items');

        $header = [];
        foreach (array_keys(self::HEADER) as $field) {
            $value = $pr->{$field};
            $header[$field] = $value instanceof \DateTimeInterface
                ? $value->format(str_ends_with($field, '_signed_at') ? 'Y-m-d H:i' : 'Y-m-d')
                : (string) ($value ?? '');
        }

        $items = $pr->items->map(fn ($item) => [
            'id' => $item->id,
            'line_type' => $item->line_type->value,
            'stock_no' => (string) ($item->stock_no ?? ''),
            'unit' => (string) ($item->unit ?? ''),
            'description' => (string) ($item->description ?? ''),
            'quantity' => self::number($item->quantity),
            'unit_cost' => self::number($item->unit_cost),
        ])->values()->all();

        return [
            'header' => $header,
            'items' => $items,
            'total' => self::number($pr->total_amount),
        ];
    }

    public static function diff(array $before, PurchaseRequest $pr): array
    {
        $after = self::snapshot($pr);

        $header = [];
        foreach (self::HEADER as $field => $label) {
            $old = $before['header'][$field] ?? '';
            $new = $after['header'][$field];
            if ($old !== $new) {
                $header[] = ['label' => $label, 'before' => $old, 'after' => $new];
            }
        }

        $oldItems = collect($before['items'] ?? [])->keyBy('id');
        $newItems = collect($after['items'])->keyBy('id');

        $added = $newItems->diffKeys($oldItems)->values()->all();
        $removed = $oldItems->diffKeys($newItems)->values()->all();

        $changed = [];
        foreach ($newItems as $id => $new) {
            $old = $oldItems->get($id);
            if (! $old) {
                continue;
            }

            $fields = [];
            foreach (self::ITEM as $field => $label) {
                if (($old[$field] ?? '') !== $new[$field]) {
                    $fields[] = ['label' => $label, 'before' => $old[$field] ?? '', 'after' => $new[$field]];
                }
            }

            if ($fields) {
                $changed[] = ['item' => $new, 'fields' => $fields];
            }
        }

        $oldTotal = $before['total'] ?? '';
        $totalChanged = $oldTotal !== $after['total'];

        return [
            'header' => $header,
            'added' => $added,
            'removed' => $removed,
            'changed' => $changed,
            'total' => $totalChanged ? ['before' => $oldTotal, 'after' => $after['total']] : null,
            'any' => $header || $added || $removed || $changed || $totalChanged,
        ];
    }

    /** "5.00" -> "5", "10.50" -> "10.5", null -> "" so equal numbers compare equal. */
    private static function number(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }
}