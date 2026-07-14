<?php

namespace App\Http\Requests\Control;

use App\Enums\HazardClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStorageLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('masters.create') === true) || ($this->user()?->can('masters.edit') === true);
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'zone' => ['required', 'string', 'max:80'],
            'bin_code' => ['required', 'string', 'max:40'],
            'hazard_class' => ['required', Rule::enum(HazardClass::class)],
        ];
    }
}
