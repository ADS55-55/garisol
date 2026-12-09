<?php

namespace App\Livewire\Hr;

use App\Enums\OrgUnitType;
use App\Models\Employee;
use App\Models\EmployeeExit;
use App\Models\OrgUnit;
use App\Models\SalaryStructure;
use App\Services\HrService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Employees')]
class EmployeesPage extends Component
{
    public string $workspace = 'HR';

    public string $search = '';

    public string $status = 'active';

    public bool $drawer = false;

    public ?int $editing = null;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $emergencyName = '';

    public string $emergencyRelation = '';

    public string $emergencyPhone = '';

    public string $departmentId = '';

    public string $designationId = '';

    public string $branchId = '';

    public string $managerId = '';

    public string $joined = '';

    public string $employmentType = 'full_time';

    public string $employeeStatus = 'active';

    public string $bankName = '';

    public string $bankAccount = '';

    public string $ifsc = '';

    public string $structureId = '';

    public bool $pf = false;

    public string $uan = '';

    public string $pfAccount = '';

    public bool $esi = false;

    public string $esiNo = '';

    public function mount(HrService $hr): void
    {
        abort_unless(auth()->user()->can('hr.view'), 403);
        $hr->ensureEmployees();
    }

    public function open(?int $id = null): void
    {
        $this->resetForm();
        $this->editing = $id;
        if ($id) {
            $employee = Employee::query()->findOrFail($id);
            $this->name = $employee->name;
            $this->phone = (string) $employee->phone;
            $this->email = (string) $employee->email;
            $this->address = (string) $employee->address;
            $this->emergencyName = (string) $employee->emergency_contact_name;
            $this->emergencyRelation = (string) $employee->emergency_contact_relation;
            $this->emergencyPhone = (string) $employee->emergency_contact_phone;
            $this->departmentId = (string) $employee->department_id;
            $this->designationId = (string) $employee->designation_id;
            $this->branchId = (string) $employee->branch_id;
            $this->managerId = (string) $employee->reporting_manager_id;
            $this->joined = $employee->date_of_joining?->format('Y-m-d') ?? '';
            $this->employmentType = $employee->employment_type;
            $this->employeeStatus = $employee->status;
            if (auth()->user()->can('hr.salary.view')) {
                $this->bankName = (string) $employee->bank_name;
                $this->bankAccount = (string) $employee->bank_account_no;
                $this->ifsc = (string) $employee->ifsc;
                $this->structureId = (string) $employee->salary_structure_id;
                $this->pf = (bool) $employee->pf_applicable;
                $this->uan = (string) $employee->uan;
                $this->pfAccount = (string) $employee->pf_account_no;
                $this->esi = (bool) $employee->esi_applicable;
                $this->esiNo = (string) $employee->esi_no;
            }
        }
        $this->drawer = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('hr.edit') || auth()->user()->can('hr.create'), 403);
        $this->validate(['name' => 'required|string|max:160']);
        $data = [
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'emergency_contact_name' => $this->emergencyName,
            'emergency_contact_relation' => $this->emergencyRelation,
            'emergency_contact_phone' => $this->emergencyPhone,
            'department_id' => $this->departmentId ?: null,
            'designation_id' => $this->designationId ?: null,
            'branch_id' => $this->branchId ?: null,
            'reporting_manager_id' => $this->managerId ?: null,
            'date_of_joining' => $this->joined ?: null,
            'employment_type' => $this->employmentType,
            'status' => $this->employeeStatus,
        ];
        if (auth()->user()->can('hr.salary.view')) {
            $data += [
                'bank_name' => $this->bankName,
                'bank_account_no' => $this->bankAccount ?: null,
                'ifsc' => $this->ifsc,
                'salary_structure_id' => $this->structureId ?: null,
                'pf_applicable' => $this->pf,
                'uan' => $this->uan ?: null,
                'pf_account_no' => $this->pfAccount,
                'esi_applicable' => $this->esi,
                'esi_no' => $this->esiNo ?: null,
            ];
        }

        if ($this->editing) {
            Employee::query()->findOrFail($this->editing)->update($data);
        } else {
            $next = (Employee::query()->max('id') ?? 0) + 1;
            $data['employee_code'] = 'EMP-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $employee = Employee::query()->create($data);
            app(HrService::class)->openBalances($employee);
        }
        $this->drawer = false;
    }

    public function startExit(): void
    {
        abort_unless($this->editing, 422);
        $employee = Employee::query()->findOrFail($this->editing);
        $employee->update(['status' => 'notice_period']);
        EmployeeExit::query()->create([
            'employee_id' => $employee->id,
            'resignation_date' => now()->toDateString(),
            'notice_days' => 30,
            'proposed_last_day' => now()->addDays(30)->toDateString(),
            'exit_type' => 'resignation',
            'status' => 'notice_period',
        ]);
        $this->drawer = false;
        $this->redirect(route('hr.exits'));
    }

    public function render()
    {
        $rows = Employee::query()
            ->with(['department', 'designation', 'branch', 'manager', 'user'])
            ->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status))
            ->when($this->search !== '', function ($q) {
                $q->where(function ($inner) {
                    $inner->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('employee_code', 'like', '%'.$this->search.'%')
                        ->orWhere('phone', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('employee_code')
            ->get();

        return view('livewire.hr.employees-page', [
            'rows' => $rows,
            'departments' => OrgUnit::query()->where('type', OrgUnitType::DEPARTMENT)->orderBy('name')->get(),
            'designations' => OrgUnit::query()->where('type', OrgUnitType::DESIGNATION)->orderBy('name')->get(),
            'branches' => OrgUnit::query()->where('type', OrgUnitType::BRANCH)->orderBy('name')->get(),
            'structures' => SalaryStructure::query()->where('is_active', true)->get(),
            'managers' => Employee::query()->where('status', '!=', 'exited')->orderBy('name')->get(),
            'canSalary' => auth()->user()->can('hr.salary.view'),
            'current' => $this->editing ? Employee::query()->find($this->editing) : null,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Employees']);
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'phone', 'email', 'address', 'emergencyName', 'emergencyRelation', 'emergencyPhone', 'departmentId', 'designationId', 'branchId', 'managerId', 'joined', 'bankName', 'bankAccount', 'ifsc', 'structureId', 'uan', 'pfAccount', 'esiNo']);
        $this->employmentType = 'full_time';
        $this->employeeStatus = 'active';
        $this->pf = false;
        $this->esi = false;
    }
}
