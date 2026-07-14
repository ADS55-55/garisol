<?php

namespace App\Http\Requests\Crm;

use App\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;

class AssignFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user
            && (
                $user->can('visits.approve')
                || $user->user_type === UserType::SALES_HEAD
                || $user->user_type === UserType::ADMIN
                || $user->hasRole('ADMIN')
            );
    }

    public function rules(): array
    {
        return [
            'follow_up_owner_id' => ['required', 'exists:users,id'],
            'next_action_date' => ['required', 'date'],
        ];
    }
}
