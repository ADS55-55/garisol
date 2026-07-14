<?php

namespace App\Http\Requests\Command;

use Illuminate\Foundation\Http\FormRequest;

class UpsertTargetsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('targets.create') || $user->can('targets.edit'));
    }

    public function rules(): array
    {
        return [
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'rows.*.booked_target' => ['required', 'numeric', 'min:0'],
            'rows.*.collected_target' => ['required', 'numeric', 'min:0'],
        ];
    }
}
