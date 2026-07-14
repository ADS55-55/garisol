<?php

namespace App\Http\Requests\Ops;

use App\Enums\StockMovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('inventory.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([StockMovementType::SAMPLE_ISSUE->value, StockMovementType::INTERNAL_ISSUE->value])],
            'product_id' => ['required', 'exists:products,id'],
            'batch_id' => ['required', 'exists:stock_batches,id'],
            'qty' => ['required', 'numeric', 'min:0.001'],
            'reason' => ['required', 'string', 'max:500'],
            'customer_id' => ['nullable', 'exists:customers,id'],
        ];
    }
}
