<?php

namespace App\Http\Requests\Control;

use App\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.edit') ?? false;
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id ?? $this->input('id');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($userId)],
            'user_type' => ['required', Rule::enum(UserType::class)],
            'phone' => ['nullable', 'string', 'max:20'],
            'employee_code' => ['nullable', 'string', 'max:40', Rule::unique('users', 'employee_code')->ignore($userId)],
            'reporting_manager_id' => ['nullable', 'exists:users,id'],
            'agency_name' => ['nullable', 'string', 'max:160'],
            'commission_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'territory' => ['nullable', 'string', 'max:120'],
            'joining_date' => ['nullable', 'date'],
            'agreement_valid_till' => ['nullable', 'date'],
            'department_id' => ['nullable', 'exists:org_units,id'],
            'designation_id' => ['nullable', 'exists:org_units,id'],
            'branch_id' => ['nullable', 'exists:org_units,id'],
            'hr_profile_id' => ['nullable', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'password' => ['nullable', 'string', 'min:8'],
        ];
    }
}
