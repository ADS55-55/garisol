<?php

namespace App\Livewire\Control\Masters;

use App\Models\CustomerGrade;
use App\Services\GradeService;
use App\Services\Settings;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class CustomerGradesPanel extends Component
{
    use AuthorizesRequests;

    public bool $showModal = false;

    public ?int $editingId = null;

    public array $form = [];

    public string $frequency = 'monthly';

    public string $flash = '';

    public function mount(Settings $settings): void
    {
        $this->authorize('viewAny', \App\Models\Product::class);
        $this->frequency = $settings->customers()['grade_recalc'];
        $this->resetForm();
    }

    public function saveFrequency(Settings $settings): void
    {
        abort_unless(auth()->user()?->can('masters.edit'), 403);
        $rules = $settings->customers();
        $rules['grade_recalc'] = $this->frequency === 'quarterly' ? 'quarterly' : 'monthly';
        $settings->put('customer_rules', $rules);
        $this->flash = 'Recalculation frequency saved.';
    }

    public function recalculate(GradeService $grades): void
    {
        abort_unless(auth()->user()?->can('masters.edit'), 403);
        $count = $grades->recalculate();
        $this->flash = "Recalculated grades. {$count} customer(s) changed.";
    }

    public function openCreate(): void
    {
        $this->authorize('create', \App\Models\Product::class);
        $this->editingId = null;
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $row = CustomerGrade::findOrFail($id);
        abort_unless(auth()->user()?->can('masters.edit'), 403);
        $this->editingId = $row->id;
        $this->form = $row->only([
            'code', 'label', 'rank', 'sales_min', 'sales_max', 'max_avg_payment_delay_days',
            'max_cheque_bounces', 'max_overdue_percent', 'auto_approve_price_variance_pct',
            'auto_approve_credit_breach_pct', 'auto_approve_credit_period_days', 'is_active',
        ]);
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.code' => ['required', 'string', 'max:20'],
            'form.label' => ['required', 'string', 'max:120'],
            'form.rank' => ['required', 'integer', 'min:1'],
            'form.sales_min' => ['nullable', 'numeric', 'min:0'],
            'form.sales_max' => ['nullable', 'numeric', 'min:0'],
            'form.max_avg_payment_delay_days' => ['nullable', 'integer', 'min:0'],
            'form.max_cheque_bounces' => ['nullable', 'integer', 'min:0'],
            'form.max_overdue_percent' => ['nullable', 'numeric', 'min:0'],
            'form.auto_approve_price_variance_pct' => ['nullable', 'numeric', 'min:0'],
            'form.auto_approve_credit_breach_pct' => ['nullable', 'numeric', 'min:0'],
            'form.auto_approve_credit_period_days' => ['nullable', 'integer', 'min:0'],
            'form.is_active' => ['boolean'],
        ])['form'];

        foreach (['sales_min', 'sales_max', 'max_avg_payment_delay_days', 'max_cheque_bounces', 'max_overdue_percent', 'auto_approve_price_variance_pct', 'auto_approve_credit_breach_pct', 'auto_approve_credit_period_days'] as $key) {
            if (($data[$key] ?? '') === '') {
                $data[$key] = null;
            }
        }
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        if ($this->editingId) {
            CustomerGrade::findOrFail($this->editingId)->update($data);
            $this->flash = 'Grade updated.';
        } else {
            CustomerGrade::create($data);
            $this->flash = 'Grade created.';
        }
        $this->showModal = false;
    }

    public function render()
    {
        return view('livewire.control.masters.customer-grades-panel', [
            'grades' => CustomerGrade::query()->withCount('customers')->orderBy('rank')->get(),
        ]);
    }

    private function resetForm(): void
    {
        $this->form = [
            'code' => '', 'label' => '', 'rank' => 1, 'sales_min' => null, 'sales_max' => null,
            'max_avg_payment_delay_days' => null, 'max_cheque_bounces' => null, 'max_overdue_percent' => null,
            'auto_approve_price_variance_pct' => null, 'auto_approve_credit_breach_pct' => null,
            'auto_approve_credit_period_days' => null, 'is_active' => true,
        ];
    }
}
