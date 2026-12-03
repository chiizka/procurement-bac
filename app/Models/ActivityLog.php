<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'action', 'subject_type', 'subject_id',
        'subject_label', 'changes', 'ip_address', 'purchase_request_id',
    ];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function document(): Attribute
    {
        return Attribute::get(fn () => match ($this->subject_type) {
            PurchaseRequest::class => 'Purchase Request',
            Rfq::class => 'RFQ',
            TwgReport::class => 'TWG Report',
            AbstractOfQuotation::class => 'Abstract',
            PurchaseOrder::class => 'Purchase Order',
            JobOrder::class => 'Job Order',
            default => '—',
        });
    }
}