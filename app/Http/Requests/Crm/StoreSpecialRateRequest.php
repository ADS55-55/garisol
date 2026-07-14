<?php

namespace App\Http\Requests\Crm;

use Illuminate\Foundation\Http\FormRequest;

class StoreSpecialRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('customers.edit') === true)
            || ($this->user()?->can('approvals.create') === true);
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'exists:products,id'],
            'special_rate' => ['required', 'numeric', 'min:0'],
            'valid_from' => ['required', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
        ];
    }
}
