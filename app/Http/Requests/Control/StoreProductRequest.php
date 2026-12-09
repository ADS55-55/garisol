<?php

namespace App\Http\Requests\Control;

use App\Enums\HazardClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('masters.create') === true) || ($this->user()?->can('masters.edit') === true);
    }

    public function rules(): array
    {
        $productId = $this->input('id');

        return [
            'item_code' => ['required', 'string', 'max:40', Rule::unique('products', 'item_code')->ignore($productId)],
            'name' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string'],
            'internal_reference' => ['nullable', 'string', 'max:80'],
            'category_id' => ['required', 'exists:categories,id'],
            'sub_category_id' => ['nullable', 'exists:categories,id'],
            'chemical_group_id' => ['nullable', 'exists:chemical_groups,id'],
            'product_family' => ['nullable', 'string', 'max:80'],
            'style_code' => ['nullable', 'string', 'max:80'],
            'hsn_code' => ['required', 'string', 'max:20'],
            'gst_rate_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'uom' => ['required', 'string', 'max:20'],
            'uom_id' => ['nullable', 'exists:units_of_measure,id'],
            'pack_size' => ['nullable', 'string', 'max:80'],
            'standard_price' => ['required', 'numeric', 'min:0'],
            'floor_price' => ['required', 'numeric', 'min:0', 'lte:standard_price'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'landed_cost' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'shelf_life_days' => ['nullable', 'integer', 'min:1'],
            'batch_tracked' => ['sometimes', 'boolean'],
            'hazard_class' => ['required', Rule::enum(HazardClass::class)],
            'is_active' => ['sometimes', 'boolean'],
            'status' => ['nullable', 'in:active,discontinued'],
            'msds' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ];
    }
}
