<?php

namespace App\Http\Requests\Ops;

use Illuminate\Foundation\Http\FormRequest;

class CancelSalesOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('orders.edit') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
