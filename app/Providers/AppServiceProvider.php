<?php

namespace App\Providers;

use App\Models\ApprovalRequest;
use App\Models\ChemicalGroup;
use App\Models\CustomerGrade;
use App\Models\Category;
use App\Models\OrgUnit;
use App\Models\TrialParameter;
use App\Models\CreditDebitNote;
use App\Models\Customer;
use App\Models\CustomerUpload;
use App\Models\CustomerPrice;
use App\Models\AttendanceDay;
use App\Models\Dispatch;
use App\Models\Employee;
use App\Models\EmployeeExit;
use App\Models\LeaveRequest;
use App\Models\PaymentCommitment;
use App\Models\VisitReport;
use App\Models\PayrollRun;
use App\Models\DispatchLine;
use App\Models\Grn;
use App\Models\GrnLine;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\PaymentAllocation;
use App\Models\PaymentReceipt;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\ReportSchedule;
use App\Models\ProductPriceHistory;
use App\Models\ReturnCase;
use App\Models\Sample;
use App\Models\SampleVersion;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\Setting;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\StockVariance;
use App\Models\Supplier;
use App\Models\TallyExport;
use App\Models\Target;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Visit;
use App\Models\Warehouse;
use App\Models\NumberSeries;
use App\Events\PaymentReceived;
use App\Listeners\NotifySalespersonOfPayment;
use App\Observers\AuditableObserver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * @var list<class-string>
     */
    private array $auditableModels = [
        User::class,
        ChemicalGroup::class,
        CustomerGrade::class,
        OrgUnit::class,
        TrialParameter::class,
        LeadSource::class,
        Category::class,
        Product::class,
        ProductPriceHistory::class,
        Supplier::class,
        Warehouse::class,
        StorageLocation::class,
        PaymentTerm::class,
        UnitOfMeasure::class,
        NumberSeries::class,
        Lead::class,
        Customer::class,
        CustomerUpload::class,
        CustomerPrice::class,
        ApprovalRequest::class,
        SalesOrder::class,
        SalesOrderLine::class,
        StockBatch::class,
        Grn::class,
        GrnLine::class,
        Dispatch::class,
        DispatchLine::class,
        StockMovement::class,
        StockVariance::class,
        Sample::class,
        SampleVersion::class,
        ReturnCase::class,
        Invoice::class,
        InvoiceLine::class,
        PaymentReceipt::class,
        PaymentAllocation::class,
        CreditDebitNote::class,
        TallyExport::class,
        Visit::class,
        VisitReport::class,
        PaymentCommitment::class,
        Target::class,
        Employee::class,
        AttendanceDay::class,
        LeaveRequest::class,
        PayrollRun::class,
        EmployeeExit::class,
        ReportSchedule::class,
        Setting::class,
        CustomerGrade::class,
        OrgUnit::class,
        TrialParameter::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        foreach ($this->auditableModels as $model) {
            $model::observe(AuditableObserver::class);
        }

        Event::listen(PaymentReceived::class, NotifySalespersonOfPayment::class);
    }
}
