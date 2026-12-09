<?php

namespace App\Http\Requests\Control;

use Illuminate\Foundation\Http\FormRequest;

class StoreWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('masters.create') === true) || ($this->user()?->can('masters.edit') === true);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:20'],
            'address' => ['required', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
