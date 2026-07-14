<?php

namespace App\Http\Requests\Ops;

use App\Enums\PaymentMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceFromDispatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('invoices.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'invoice_date' => ['required', 'date'],
            'cash_sale' => ['sometimes', 'boolean'],
            'payment_mode' => [
                Rule::requiredIf(fn () => (bool) $this->boolean('cash_sale')),
                'nullable',
                Rule::enum(PaymentMode::class),
            ],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'cheque_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
