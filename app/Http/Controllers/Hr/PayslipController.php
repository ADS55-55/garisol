<?php

namespace App\Http\Controllers\Hr;

use App\Models\Employee;
use App\Models\PayrollLine;
use App\Services\Settings;
use Symfony\Component\HttpFoundation\Response;

class PayslipController
{
    public function __invoke(PayrollLine $line, Settings $settings): Response
    {
        $line->loadMissing(['run', 'employee']);
        $employee = Employee::query()->where('user_id', auth()->id())->first();
        abort_unless($employee && (int) $line->employee_id === (int) $employee->id, 403);
        abort_unless($line->run && $line->run->status === 'published', 403);

        $html = view('hr.payslip', [
            'company' => $settings->company(),
            'line' => $line,
            'employee' => $line->employee,
        ])->render();

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4')->download(
                'payslip-'.$line->run->year.'-'.str_pad((string) $line->run->month, 2, '0', STR_PAD_LEFT).'.pdf'
            );
        }

        return response($html, 200, [
            'Content-Type' => 'text/html',
            'Content-Disposition' => 'attachment; filename="payslip.html"',
        ]);
    }
}
