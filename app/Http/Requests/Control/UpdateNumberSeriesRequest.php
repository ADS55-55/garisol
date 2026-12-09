<?php

namespace App\Http\Requests\Control;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNumberSeriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('masters.edit') ?? false;
    }

    public function rules(): array
    {
        return [
            'prefix' => ['required', 'string', 'max:40'],
            'fy_label' => ['required', 'string', 'max:10'],
            'pad_length' => ['required', 'integer', 'min:3', 'max:8'],
            'next_number' => ['required', 'integer', 'min:1'],
            'reset_rule' => ['required', 'in:yearly,never'],
        ];
    }
}
