<?php

namespace App\Http\Requests\Command;

use Illuminate\Foundation\Http\FormRequest;

class ActOnApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('approvals.approve') ?? false;
    }

    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:1000'],
            'modifications' => ['nullable', 'array'],
        ];
    }
}
