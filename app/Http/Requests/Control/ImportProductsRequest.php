<?php

namespace App\Http\Requests\Control;

use Illuminate\Foundation\Http\FormRequest;

class ImportProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('masters.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'csv' => ['required', 'file', 'extensions:csv,txt,xlsx', 'max:5120'],
        ];
    }
}
