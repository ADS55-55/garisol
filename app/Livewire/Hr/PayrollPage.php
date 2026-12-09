<?php

namespace App\Livewire\Hr;

use App\Models\PayrollRun;
use App\Services\HrService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts.garrisol')]
#[Title('Payroll & Payslips')]
class PayrollPage extends Component
{
    public string $workspace = 'HR';

    public int $month;

    public int $year;

    public string $flash = '';

    public ?int $slip = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('hr.salary.view'), 403);
        $this->month = (int) now()->month;
        $this->year = (int) now()->year;
    }

    public function build(HrService $hr): void
    {
        try {
            $hr->buildPayroll($this->month, $this->year, auth()->user());
            $this->flash = 'Payroll calculated from attendance and salary structures.';
        } catch (HttpException $e) {
            $this->flash = $e->getMessage();
        }
    }

    public function publish(HrService $hr): void
    {
        $run = PayrollRun::query()->where('month', $this->month)->where('year', $this->year)->first();
        if ($run) {
            $hr->publishPayroll($run);
            $this->flash = 'Payslips published. Employees can open their own.';
        }
    }

    public function render()
    {
        $run = PayrollRun::query()->with('lines.employee')->where('month', $this->month)->where('year', $this->year)->first();

        return view('livewire.hr.payroll-page', [
            'run' => $run,
            'open' => $run && $this->slip ? $run->lines->firstWhere('id', $this->slip) : null,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Payroll & Payslips']);
    }
}
