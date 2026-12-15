<?php

namespace App\Http\Requests\Crm;

use App\Rules\Gstin;
use Illuminate\Foundation\Http\FormRequest;

class SubmitOnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can('customers.create') === true)
            || ($this->user()?->can('approvals.create') === true);
    }

    public function rules(): array
    {
        return [
            'lead_id' => ['nullable', 'exists:leads,id'],
            'name' => ['required', 'string', 'max:190'],
            'gstin' => ['nullable', 'string', 'max:15', new Gstin],
            'pan' => ['nullable', 'string', 'max:10', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'msme_no' => ['nullable', 'string', 'max:40'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:80'],
            'state_code' => ['required', 'string', 'size:2'],
            'contact_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:190'],
            'bank_details' => ['nullable', 'array'],
            'bank_details.bank_name' => ['nullable', 'string', 'max:120'],
            'bank_details.account_no' => ['nullable', 'string', 'max:40'],
            'bank_details.ifsc' => ['nullable', 'string', 'max:20'],
            'payment_term_id' => ['required', 'exists:payment_terms,id'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'credit_period_days' => ['required', 'integer', 'min:0', 'max:365'],
            'grade_id' => ['nullable', 'exists:customer_grades,id'],
            'price_mode' => ['required', 'in:master,master_custom,custom'],
            'price_rates' => ['nullable', 'array'],
            'price_rates.*' => ['nullable', 'numeric', 'min:0'],
            'owner_id' => ['nullable', 'exists:users,id'],
            'gst_cert' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'pan_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'cheque_leaf' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'pan.regex' => 'Enter a valid PAN (e.g. ABCDE1234F), or leave it blank.',
            'gstin.max' => 'GSTIN must be 15 characters, or leave it blank.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $nullable = ['gstin', 'pan', 'msme_no', 'email'];
        $merged = [];
        foreach ($nullable as $field) {
            $value = $this->input($field);
            $merged[$field] = is_string($value) && trim($value) === '' ? null : (is_string($value) ? strtoupper(trim($value)) : $value);
        }
        $this->merge($merged);
    }
}
