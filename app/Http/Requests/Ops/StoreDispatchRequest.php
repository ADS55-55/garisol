<?php

namespace App\Http\Requests\Ops;

use Illuminate\Foundation\Http\FormRequest;

class StoreDispatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('dispatch.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'dispatch_date' => ['required', 'date'],
            'vehicle_no' => ['nullable', 'string', 'max:40'],
            'eway_bill_no' => ['nullable', 'string', 'max:40'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.so_line_id' => ['required', 'integer', 'exists:sales_order_lines,id'],
            'lines.*.batch_id' => ['required', 'integer', 'exists:stock_batches,id'],
            'lines.*.qty' => ['required', 'numeric', 'min:0.001'],
            'lines.*.override_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
