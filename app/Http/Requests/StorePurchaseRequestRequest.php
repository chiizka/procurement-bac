<?php

namespace App\Http\Requests;

use App\Enums\DocStatus;
use App\Enums\LineType;
use App\Models\PurchaseRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $pr = $this->route('purchase_request'); // null on create

        if (! $user) {
            return false;
        }

        return $pr ? $user->can('update', $pr) : $user->can('create', PurchaseRequest::class);
    }

    public function rules(): array
    {
        $pr = $this->route('purchase_request'); // null on create
        $actions = $this->user()->isEndUser() ? ['draft', 'submit'] : ['draft', 'created'];

        // Items are required for submit/create, and for any PR that is already past Draft.
        $creating = in_array($this->input('action'), ['created', 'submit'], true)
            || ($pr && $pr->status !== DocStatus::Draft);

        return [
            'action' => ['required', Rule::in($actions)],

            'title' => ['nullable', 'string', 'max:255'],
            'pr_date' => ['required', 'date'],
            'entity_name' => ['required', 'string', 'max:255'],
            'fund_cluster' => ['nullable', 'string', 'max:50'],
            'office_section' => ['required', 'string', 'max:255'],
            'responsibility_center_code' => ['nullable', 'string', 'max:50'],
            'purpose' => ['required', 'string'],
            'end_user' => ['nullable', 'string', 'max:255'],
            'requested_by' => ['nullable', 'string', 'max:255'],
            'approved_by' => ['nullable', 'string', 'max:255'],
            'requested_by_position' => ['nullable', 'string', 'max:255'],
            'certified_funds_available' => ['nullable', 'string', 'max:255'],
            'certified_funds_available_position' => ['nullable', 'string', 'max:255'],
            'approved_by_position' => ['nullable', 'string', 'max:255'],
            'requested_by_signed_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'certified_funds_available_signed_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'approved_by_signed_at' => ['nullable', 'date_format:Y-m-d\TH:i'],

            'items' => $creating ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'items.*.id' => ['nullable', 'integer', 'distinct'],
            'items.*.line_type' => ['required', Rule::enum(LineType::class)],
            'items.*.stock_no' => ['nullable', 'string', 'max:50'],
            'items.*.unit' => ['nullable', 'string', 'max:50'],
            'items.*.description' => ['required', 'string'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'pr_no' => $this->user()->isEndUser()
                ? ['exclude']
                : ['nullable', 'string', 'max:50', Rule::unique('purchase_requests', 'pr_no')->ignore($pr?->id)],
                    ];
    }
}