<?php

namespace App\Http\Requests\Ops;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('inventory.create') === true)
            || ($this->user()?->can('inventory.edit') === true);
    }

    public function rules(): array
    {
        return [
            'batch_id' => ['required', 'exists:stock_batches,id'],
            'counted_qty' => ['required', 'numeric', 'min:0'],
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
