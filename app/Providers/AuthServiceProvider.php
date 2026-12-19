<?php

namespace App\Providers;

use App\Enums\UserType;
use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Dispatch;
use App\Models\ExpenseHead;
use App\Models\HsnCode;
use App\Models\LedgerAccount;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\NumberSeries;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Supplier;
use App\Models\StorageLocation;
use App\Models\Target;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Visit;
use App\Models\Warehouse;
use App\Policies\ApprovalPolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\DispatchPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\LeadPolicy;
use App\Policies\MasterPolicy;
use App\Policies\SalesOrderPolicy;
use App\Policies\TargetPolicy;
use App\Policies\UserPolicy;
use App\Policies\VisitPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Customer::class => CustomerPolicy::class,
        SalesOrder::class => SalesOrderPolicy::class,
        Dispatch::class => DispatchPolicy::class,
        Visit::class => VisitPolicy::class,
        Invoice::class => InvoicePolicy::class,
        Lead::class => LeadPolicy::class,
        User::class => UserPolicy::class,
        AuditLog::class => AuditLogPolicy::class,
        ApprovalRequest::class => ApprovalPolicy::class,
        Category::class => MasterPolicy::class,
        Product::class => MasterPolicy::class,
        CustomerPrice::class => MasterPolicy::class,
        Supplier::class => MasterPolicy::class,
        Warehouse::class => MasterPolicy::class,
        StorageLocation::class => MasterPolicy::class,
        PaymentTerm::class => MasterPolicy::class,
        ExpenseHead::class => MasterPolicy::class,
        HsnCode::class => MasterPolicy::class,
        LedgerAccount::class => MasterPolicy::class,
        LeadSource::class => MasterPolicy::class,
        NumberSeries::class => MasterPolicy::class,
        UnitOfMeasure::class => MasterPolicy::class,
        Target::class => TargetPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        Gate::before(function (User $user, string $ability) {
            if ($user->user_type === UserType::ADMIN || $user->hasRole('ADMIN')) {
                return true;
            }

            return null;
        });
    }
}
