<?php

namespace App\Http\Requests\Ops;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreGrnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('inventory.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'po_ref' => ['nullable', 'string', 'max:80'],
            'purchase_order_id' => ['nullable', 'exists:purchase_orders,id'],
            'supplier_invoice_no' => ['required', 'string', 'max:80'],
            'supplier_invoice_date' => ['required', 'date'],
            'inspected_by' => ['nullable', 'string', 'max:120'],
            'msds_verified' => ['sometimes', 'boolean'],
            'condition_note' => ['nullable', 'string'],
            'hazard_override_note' => ['nullable', 'string', 'max:500'],
            'inward_type' => ['nullable', 'in:own_manufacturing,third_party,customer_return'],
            'return_invoice_id' => ['nullable', 'exists:invoices,id'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'exists:products,id'],
            'lines.*.batch_no' => ['required', 'string', 'max:80'],
            'lines.*.mfg_date' => ['nullable', 'date'],
            'lines.*.expiry_date' => ['nullable', 'date', 'after_or_equal:today', 'after_or_equal:lines.*.mfg_date'],
            'lines.*.qty_received' => ['required', 'numeric', 'gt:0'],
            'lines.*.qty_accepted' => ['required', 'numeric', 'min:0'],
            'lines.*.qty_rejected' => ['required', 'numeric', 'min:0'],
            'lines.*.rate' => ['required', 'numeric', 'gt:0'],
            'lines.*.location_id' => ['required', 'exists:storage_locations,id'],
            'lines.*.pack_qty' => ['nullable', 'numeric', 'gt:0'],
            'lines.*.pack_count' => ['nullable', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'lines.*.expiry_date.after_or_equal' => 'Expiry date cannot be in the past.',
            'lines.*.qty_received.gt' => 'Received quantity must be greater than zero.',
            'lines.*.rate.gt' => 'Rate must be greater than zero.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach ($this->input('lines', []) as $i => $line) {
                $received = (float) ($line['qty_received'] ?? 0);
                $accepted = (float) ($line['qty_accepted'] ?? 0);
                $rejected = (float) ($line['qty_rejected'] ?? 0);
                if (abs(($accepted + $rejected) - $received) > 0.0001) {
                    $validator->errors()->add("lines.$i.qty_received", 'Received must equal accepted + rejected.');
                }
            }
            if ($this->input('inward_type') === 'customer_return' && blank($this->input('return_invoice_id'))) {
                $validator->errors()->add('return_invoice_id', 'A customer return must name the invoice.');
            }
        });
    }
}
