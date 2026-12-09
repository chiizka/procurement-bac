<?php

namespace App\Models;

use App\Enums\DocStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rfq extends Model
{
    use SoftDeletes, LogsActivity;

    public function logLabel(): string
    {
        return 'RFQ '.$this->rfq_no;
    }

    protected $fillable = [
        'purchase_request_id', 'rfq_no', 'lot_label', 'rfq_date', 'deadline_at',
        'purpose', 'bac_chairperson', 'contract_duration', 'delivery_area',
        'bac_chairperson_signed_at',
        'total_amount', 'status', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'rfq_date' => 'date',
            'bac_chairperson_signed_at' => 'datetime:Y-m-d H:i:s',
            'deadline_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'status' => DocStatus::class,
        ];
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(RfqItem::class)->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function twgReport(): HasOne
    {
        return $this->hasOne(TwgReport::class);
    }

    public function logPurchaseRequestId(): ?int
    {
        return $this->purchase_request_id;
    }
}
