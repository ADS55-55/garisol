<?php

namespace App\Livewire\Crm;

use App\Models\Customer;
use App\Models\CustomerGrade;
use App\Services\GradeService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class CustomerGradeAction extends Component
{
    use AuthorizesRequests;

    public int $customerId;

    public bool $show = false;

    public ?int $gradeId = null;

    public string $reason = '';

    public bool $locked = false;

    public function open(): void
    {
        $customer = $this->customer();
        $this->authorize('grade', $customer);
        $this->gradeId = $customer->grade_id ?: GradeService::defaultGradeId();
        $this->locked = (bool) $customer->grade_locked;
        $this->reason = '';
        $this->resetValidation();
        $this->show = true;
    }

    public function save(GradeService $grades): void
    {
        $customer = $this->customer();
        $this->authorize('grade', $customer);
        $this->validate($this->rules());

        $grade = CustomerGrade::query()->where('is_active', true)->findOrFail($this->gradeId);
        $grades->saveManual($customer, $grade, auth()->user(), trim($this->reason), $this->locked);
        $this->show = false;
        $this->dispatch('customer-graded');
    }

    public function letSystemDecide(GradeService $grades): void
    {
        $customer = $this->customer();
        $this->authorize('grade', $customer);
        $this->validate($this->rules());

        $grades->unlockAndRecalculate($customer, auth()->user(), trim($this->reason));
        $this->show = false;
        $this->dispatch('customer-graded');
    }

    public function render(GradeService $grades)
    {
        $customer = Customer::query()->with('grade')->findOrFail($this->customerId);
        $suggestion = $this->show ? $grades->suggest($customer) : null;
        $metrics = $this->show ? $grades->metrics($customer) : null;

        return view('livewire.crm.customer-grade-action', [
            'customer' => $customer,
            'grades' => $this->show ? CustomerGrade::query()->where('is_active', true)->orderBy('rank')->get() : collect(),
            'suggestion' => $suggestion,
            'metrics' => $metrics,
        ]);
    }

    private function customer(): Customer
    {
        return Customer::query()->with('grade')->findOrFail($this->customerId);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'gradeId' => ['required', 'exists:customer_grades,id'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'locked' => ['boolean'],
        ];
    }
}
