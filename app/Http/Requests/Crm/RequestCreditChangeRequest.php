<?php

namespace App\Http\Requests\Crm;

use Illuminate\Foundation\Http\FormRequest;

class RequestCreditChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('customers.edit') === true)
            || ($this->user()?->can('approvals.create') === true);
    }

    public function rules(): array
    {
        return [
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'credit_period_days' => ['required', 'integer', 'min:0', 'max:365'],
            'payment_term_id' => ['nullable', 'exists:payment_terms,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
