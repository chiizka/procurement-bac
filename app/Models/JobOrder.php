<?php

namespace App\Models;

use App\Enums\DocStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobOrder extends Model
{
    protected $fillable = [
        'abstract_id', 'jo_no', 'jo_date', 'account_of', 'twg_supplier_id',
        'supplier_name', 'supplier_address', 'supplier_tin', 'supplier_contact_no',
        'delivery_period', 'place_of_delivery',
        'deductions', 'total_amount', 'deductions_total', 'grand_total',
        'approver_name', 'approver_position', 'accountant_name',
        'approver_signed_at', 'accountant_signed_at', 'supplier_signed_at',
        'status', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'jo_date' => 'date',
            'approver_signed_at' => 'datetime:Y-m-d H:i:s',
            'accountant_signed_at' => 'datetime:Y-m-d H:i:s',
            'supplier_signed_at' => 'datetime:Y-m-d H:i:s',
            'deductions' => 'array',
            'total_amount' => 'decimal:2',
            'deductions_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'status' => DocStatus::class,
        ];
    }

    public function abstractOfQuotation(): BelongsTo
    {
        return $this->belongsTo(AbstractOfQuotation::class, 'abstract_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(TwgSupplier::class, 'twg_supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(JobOrderItem::class)->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Procurement edits. BAC and Admin only see a JO once it is Created. */
    public function isViewableBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->status === DocStatus::Created || $user->hasRole(Role::Procurement, Role::Admin);
    }

    public function logLabel(): string
    {
        return 'JO '.$this->jo_no;     // JobOrder: 'JO '.$this->jo_no  (use your real column names)
    }

    public function logPurchaseRequestId(): ?int
    {
        return AbstractOfQuotation::find($this->abstract_id)?->logPurchaseRequestId();
    }
}
