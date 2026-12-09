<?php

namespace App\Support;

use App\Models\DocumentEditLog;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\TwgReport;
use App\Models\PurchaseOrder;
use App\Models\JobOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class DocumentAudit
{
    public static function snapshot(Model $document): array
    {
        $data = self::fields($document);
        if ($document instanceof PurchaseOrder || $document instanceof JobOrder) {
            $data['awarded_supplier'] = $document->supplier?->name.' (#'.$document->twg_supplier_id.')';
        }
        if ($document instanceof PurchaseRequest || $document instanceof Rfq || $document instanceof PurchaseOrder || $document instanceof JobOrder) {
            $data['items'] = $document->items()->get()->map(fn ($item) => self::fields($item))->all();
        }
        if ($document instanceof TwgReport) {
            $data['suppliers'] = $document->suppliers()->with('quotes.rfqItem')->get()->map(function ($supplier) {
                $fields = self::fields($supplier);
                $fields['quotes'] = $supplier->quotes->sortBy('rfq_item_id')->values()->map(fn ($quote) => [
                    'item' => $quote->rfqItem?->description,
                    'unit_price' => $quote->unit_price,
                    'brand' => $quote->brand,
                ])->all();
                return $fields;
            })->all();
        }
        return Arr::dot($data);
    }

    private static function fields(Model $model): array
    {
        return collect($model->attributesToArray())->reject(fn ($value, $key) =>
            in_array($key, ['id', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by', 'sort_order', 'content_changed_at'])
            || str_ends_with($key, '_id')
        )->all();
    }

    public static function fieldLabel(string $field): string
    {
        $parts = explode('.', $field);
        return collect($parts)->map(function ($part, $index) use ($parts) {
            if (ctype_digit((string) $part)) {
                return ($parts[$index - 1] ?? '') === 'evaluations' ? 'Supplier #'.$part : (string) ((int) $part + 1);
            }
            return \Illuminate\Support\Str::headline($part);
        })->implode(' › ');
    }

    public static function record(Model $document, array $before, User $editor): ?DocumentEditLog
    {
        $after = self::snapshot($document->fresh());
        $changes = [];
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $field) {
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;
            if ($old !== $new) {
                $changes[$field] = ['before' => $old, 'after' => $new];
            }
        }
        if ($changes) {
            return DocumentEditLog::create([
                'document_type' => $document->getMorphClass(), 'document_id' => $document->id,
                'user_id' => $editor->id, 'editor_name' => $editor->name,
                'changes' => $changes, 'created_at' => now(),
            ]);
        }

        return null;
    }
}
