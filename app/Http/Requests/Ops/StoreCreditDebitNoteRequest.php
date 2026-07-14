<?php

namespace App\Http\Requests\Ops;

use App\Enums\NoteType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCreditDebitNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('accounts.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'invoice_id' => ['required', 'exists:invoices,id'],
            'type' => ['required', Rule::enum(NoteType::class)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'gst_amount' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:2000'],
            'evidence' => ['nullable', 'array', 'max:5'],
            'evidence.*' => ['file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp'],
        ];
    }
}
