<?php

namespace App\Http\Requests\Crm;

use App\Enums\VisitOutcome;
use App\Enums\VisitType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('visits.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'subject_type' => ['required', Rule::in(['customer', 'lead'])],
            'customer_id' => ['nullable', 'required_if:subject_type,customer', 'exists:customers,id'],
            'lead_id' => ['nullable', 'required_if:subject_type,lead', 'exists:leads,id'],
            'parent_visit_id' => ['nullable', 'exists:visits,id'],
            'visit_type' => ['required', Rule::enum(VisitType::class)],
            'visit_date' => ['required', 'date'],
            'customer_response' => ['required', 'string', 'min:3'],
            'outcome' => ['required', Rule::enum(VisitOutcome::class)],
            'products_discussed' => ['nullable', 'array'],
            'products_discussed.*' => ['integer', 'exists:products,id'],
            'next_action' => ['nullable', 'string', 'max:500'],
            'next_action_date' => ['nullable', 'date'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $type = $this->input('subject_type');
            if ($type === 'customer' && $this->filled('lead_id')) {
                $validator->errors()->add('lead_id', 'Choose either a customer or a lead.');
            }
            if ($type === 'lead' && $this->filled('customer_id')) {
                $validator->errors()->add('customer_id', 'Choose either a customer or a lead.');
            }
        });
    }
}
