<?php

namespace App\Http\Requests\Control;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentTermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('masters.create') === true) || ($this->user()?->can('masters.edit') === true);
    }

    public function rules(): array
    {
        $id = $this->input('id');

        return [
            'label' => ['required', 'string', 'max:120', 'unique:payment_terms,label,'.($id ?: 'NULL').',id'],
            'credit_days' => ['required', 'integer', 'min:0', 'max:365'],
            'advance_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string'],
        ];
    }
}
