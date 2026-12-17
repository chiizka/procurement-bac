<?php

namespace App\Models;

use App\Enums\DocStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\RfqItem;
use App\Enums\LineType;
use App\Models\Concerns\LogsActivity;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PurchaseRequest extends Model
{
     use SoftDeletes, LogsActivity;  

    public const SIGNATORY_ROLES = [
        'requested_by' => 'Requested by',
        'certified_funds_available' => 'Certified Funds Available',
        'approved_by' => 'Approved by',
    ];

    public function logLabel(): string
    {
        return filled($this->pr_no) ? 'PR '.$this->pr_no : 'PR ('.$this->label().')';
    }

    protected function fundCluster(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn () => '101',
            set: fn () => '101',
        );
    }

    protected $attributes = ['fund_cluster' => '101'];

    protected static function booted(): void
    {
        static::saving(fn (self $pr) => $pr->fund_cluster = '101');
    }

    protected $fillable = [
        'pr_no', 'pr_date', 'entity_name', 'fund_cluster', 'office_section',
        'responsibility_center_code', 'purpose', 'end_user', 'total_amount',
        'requested_by', 'approved_by', 'requested_by_position', 'certified_funds_available', 'certified_funds_available_position', 'approved_by_position', 'status', 'created_by', 'updated_by',
        'requested_by_signed_at', 'certified_funds_available_signed_at', 'approved_by_signed_at',
        'is_group', 'group_id', 'title', 'submitted_at', 'accepted_at', 'accepted_by', 'reopen_note', 'content_changed_at','reopened_from', 'review_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'pr_date' => 'date',
            // The signing times are local Philippine clock times transcribed from paper.
            'requested_by_signed_at' => 'datetime:Y-m-d H:i:s',
            'certified_funds_available_signed_at' => 'datetime:Y-m-d H:i:s',
            'approved_by_signed_at' => 'datetime:Y-m-d H:i:s',
            'total_amount' => 'decimal:2',
            'status' => DocStatus::class,
            'is_group' => 'boolean',
            'submitted_at' => 'datetime',
            'accepted_at' => 'datetime',
            'content_changed_at' => 'datetime',
            'review_snapshot' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrItem::class)->orderBy('sort_order');
    }

    public function rfqs(): HasMany
    {
        return $this->hasMany(Rfq::class)->orderBy('rfq_date')->orderBy('id');
    }

    /** How many PR item lines are on at least one (non-deleted) RFQ. */
    public function coverage(): array
    {
        $items = $this->items()->where('line_type', 'item');

        $total = (clone $items)->count();
        $covered = (clone $items)->whereIn(
            'id',
            RfqItem::query()->whereHas('rfq')->whereNotNull('pr_item_id')->select('pr_item_id')
        )->count();

        return ['total' => $total, 'covered' => $covered];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(self::class, 'group_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(self::class, 'group_id')->orderBy('pr_no');
    }

    /** Lots defined by the PR's item headers, with source PRs when present. */
    public function lots(): Collection
    {
        $lots = collect();
        $current = null;

        foreach ($this->items as $item) {
            if ($item->line_type === LineType::LotHeader) {
                if ($current) {
                    $lots->push($current);
                }
                $current = ['name' => $item->description, 'total' => 0.0, 'prs' => [], 'item_ids' => [$item->id]];
                continue;
            }

            if (! $current) {
                continue;
            }

            $current['item_ids'][] = $item->id;
            $current['total'] += (float) ($item->amount ?? 0);

            $source = $item->sourceItem?->purchaseRequest;
            if ($source) {
                $current['prs'][$source->id] = $source->pr_no;
            }
        }

        if ($current) {
            $lots->push($current);
        }

        return $lots;
    }

    public function logPurchaseRequestId(): ?int
    {
        return $this->id;
    }

    public function label(): string
    {
        return filled($this->title) ? $this->title : Str::limit((string) $this->purpose, 60);
    }

    public function scopeAwaitingReview($query)
    {
        return $query->where('status', DocStatus::Submitted->value);
    }

}
