<?php

namespace App\Providers;

use App\Models\ApprovalRequest;
use App\Models\Category;
use App\Models\CreditDebitNote;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Dispatch;
use App\Models\DispatchLine;
use App\Models\Grn;
use App\Models\GrnLine;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Lead;
use App\Models\PaymentAllocation;
use App\Models\PaymentReceipt;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\Setting;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\StockVariance;
use App\Models\Supplier;
use App\Models\Target;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\Visit;
use App\Models\Warehouse;
use App\Models\NumberSeries;
use App\Observers\AuditableObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * @var list<class-string>
     */
    private array $auditableModels = [
        User::class,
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
        Invoice::class,
        InvoiceLine::class,
        PaymentReceipt::class,
        PaymentAllocation::class,
        CreditDebitNote::class,
        Visit::class,
        Target::class,
        Setting::class,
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
    }
}
