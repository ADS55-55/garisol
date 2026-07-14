<?php

namespace App\Http\Requests\Crm;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('customers.create') === true)
            || ($this->user()?->can('visits.create') === true);
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:190'],
            'contact_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'city' => ['required', 'string', 'max:80'],
            'source' => ['nullable', 'string', 'max:80'],
            'interest_level' => ['nullable', 'string', 'max:40'],
            'products_discussed' => ['nullable', 'array'],
            'products_discussed.*' => ['string', 'max:120'],
        ];
    }
}
