<?php

namespace App\Http\Requests\Control;

use Illuminate\Foundation\Http\FormRequest;

class StoreUnitOfMeasureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('masters.create') === true) || ($this->user()?->can('masters.edit') === true);
    }

    public function rules(): array
    {
        $id = $this->input('id');

        return [
            'code' => ['required', 'string', 'max:20', 'unique:units_of_measure,code,'.($id ?: 'NULL').',id'],
            'name' => ['required', 'string', 'max:80'],
            'base_unit_id' => ['nullable', 'exists:units_of_measure,id'],
            'base_factor' => ['required', 'numeric', 'min:0.000001'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
