<?php

namespace App\Http\Requests\Control;

use App\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'user_type' => ['required', Rule::enum(UserType::class)],
            'phone' => ['nullable', 'string', 'max:20'],
            'employee_code' => ['nullable', 'string', 'max:40', 'unique:users,employee_code'],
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
        ];
    }
}
