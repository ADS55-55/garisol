<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShellController;
use App\Livewire\Admin\MastersPage;
use App\Livewire\Admin\UsersPage;
use App\Livewire\Command\ApprovalDetailPage;
use App\Livewire\Command\ApprovalsPage;
use App\Livewire\Command\OverviewPage;
use App\Livewire\Command\PerformanceBoardPage;
use App\Livewire\Command\TargetsPage;
use App\Livewire\Control\MastersHubPage;
use App\Livewire\Control\UsersRolesPage;
use App\Livewire\Crm\Customer360;
use App\Livewire\Crm\CustomerBuyerLoginPage;
use App\Livewire\Crm\CustomersIndex;
use App\Livewire\Crm\FollowUpsBoard;
use App\Livewire\Crm\LeadsPage;
use App\Livewire\Crm\OnboardingWizard;
use App\Livewire\Crm\PipelinePage;
use App\Livewire\Crm\SalesTeamPage;
use App\Livewire\Crm\VisitFeedPage;
use App\Livewire\Ops\AdjustmentsPage;
use App\Livewire\Ops\CurrentStockPage;
use App\Livewire\Ops\DispatchCreatePage;
use App\Livewire\Ops\DispatchQueuePage;
use App\Livewire\Ops\GrnInwardPage;
use App\Livewire\Ops\InvoiceCreatePage;
use App\Livewire\Ops\InvoiceDetailPage;
use App\Livewire\Ops\InvoicesIndexPage;
use App\Livewire\Ops\NotesPage;
use App\Livewire\Ops\OrderDetailPage;
use App\Livewire\Ops\OrdersCreatePage;
use App\Livewire\Ops\OrdersIndexPage;
use App\Livewire\Ops\OutwardPage;
use App\Livewire\Ops\ReceiptsPage;
use App\Livewire\Ops\ReceivablesPage;
use App\Livewire\Portal\PortalCollectPaymentPage;
use App\Livewire\Portal\PortalCustomerShow;
use App\Livewire\Portal\PortalCustomersPage;
use App\Livewire\Portal\PortalFollowUpsPage;
use App\Livewire\Portal\PortalHomePage;
use App\Livewire\Portal\PortalMeetNewPage;
use App\Livewire\Portal\PortalMeetVisitPage;
use App\Livewire\Portal\PortalNotificationsPage;
use App\Livewire\Portal\PortalOrderCreate;
use App\Livewire\Portal\PortalOrderShow;
use App\Livewire\Portal\PortalOrdersPage;
use App\Livewire\Portal\PortalRelationshipVisitPage;
use App\Livewire\Portal\PortalTargetsPage;
use App\Livewire\Portal\PortalTodayPage;
use App\Livewire\Portal\PortalVisitsPage;
use App\Livewire\Buyer\BuyerHomePage;
use App\Livewire\Buyer\BuyerLoginPage;
use App\Livewire\Buyer\BuyerOrderCreatePage;
use App\Livewire\Buyer\BuyerOrdersPage;
use App\Livewire\Buyer\BuyerOutstandingPage;
use App\Livewire\Buyer\BuyerProductsPage;
use App\Http\Controllers\Ops\DeliveryChallanController;
use App\Http\Controllers\Ops\TaxInvoicePrintController;
use App\Support\Navigation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route(Navigation::homeRoute(auth()->user()));
    })->name('dashboard');

    Route::get('/masters', MastersPage::class)->name('admin.masters');
    Route::get('/users', UsersPage::class)->name('admin.users');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/customers/{customer}', Customer360::class)
        ->middleware('permission:customers.view')
        ->name('customers.show');

    Route::prefix('command')->name('command.')->group(function () {
        Route::get('/overview', OverviewPage::class)->name('overview');
        Route::get('/approvals', ApprovalsPage::class)
            ->middleware('permission:approvals.view')->name('approvals');
        Route::get('/approvals/{approval}', ApprovalDetailPage::class)
            ->middleware('permission:approvals.view')->name('approvals.show');
        Route::get('/targets', TargetsPage::class)
            ->middleware('permission:targets.view')->name('targets');
        Route::get('/performance', PerformanceBoardPage::class)
            ->middleware('permission:targets.view')->name('performance');
    });

    Route::prefix('crm')->name('crm.')->group(function () {
        Route::get('/customers', CustomersIndex::class)
            ->middleware('permission:customers.view')->name('customers');
        Route::get('/customers/{customer}/buyer-login', CustomerBuyerLoginPage::class)
            ->middleware('permission:customers.view')->name('customers.buyer-login');
        Route::get('/customers/{customer}', Customer360::class)
            ->middleware('permission:customers.view')->name('customers.show');
        Route::get('/leads', LeadsPage::class)
            ->middleware('permission:customers.view')->name('leads');
        Route::get('/onboarding/{lead?}', OnboardingWizard::class)
            ->middleware('permission:customers.create')->name('onboarding');
        Route::get('/visits', VisitFeedPage::class)
            ->middleware('permission:visits.view')->name('visits');
        Route::get('/followups', FollowUpsBoard::class)
            ->middleware('permission:visits.view')->name('followups');
        Route::get('/pipeline', PipelinePage::class)
            ->middleware('permission:visits.view')->name('pipeline');
        Route::get('/team', SalesTeamPage::class)
            ->middleware('permission:targets.view')->name('team');
        Route::get('/pricelists', fn () => app(ShellController::class)->placeholder(request(), 'CRM', 'Price Lists'))
            ->middleware('permission:customers.view')->name('pricelists');
    });

    Route::prefix('ops')->name('ops.')->group(function () {
        Route::get('/orders', OrdersIndexPage::class)
            ->middleware('permission:orders.view')->name('orders');
        Route::get('/orders/create', OrdersCreatePage::class)
            ->middleware('permission:orders.create')->name('orders.create');
        Route::get('/orders/{order}', OrderDetailPage::class)
            ->middleware('permission:orders.view')->name('orders.show');
        Route::get('/dispatch', DispatchQueuePage::class)
            ->middleware('permission:dispatch.view')->name('dispatch');
        Route::get('/dispatch/orders/{order}', DispatchCreatePage::class)
            ->middleware('permission:dispatch.create')->name('dispatch.create');
        Route::get('/dispatch/{dispatch}/challan', DeliveryChallanController::class)
            ->middleware('permission:dispatch.view')->name('dispatch.challan');
        Route::get('/invoices', InvoicesIndexPage::class)
            ->middleware('permission:invoices.view')->name('invoices');
        Route::get('/invoices/create/{dispatch}', InvoiceCreatePage::class)
            ->middleware('permission:invoices.create')->name('invoices.create');
        Route::get('/invoices/{invoice}', InvoiceDetailPage::class)
            ->middleware('permission:invoices.view')->name('invoices.show');
        Route::get('/invoices/{invoice}/print', TaxInvoicePrintController::class)
            ->middleware('permission:invoices.view')->name('invoices.print');

        Route::prefix('inventory')->name('inventory.')->middleware('permission:inventory.view')->group(function () {
            Route::get('/stock', CurrentStockPage::class)->name('stock');
            Route::get('/inward', GrnInwardPage::class)->name('inward');
            Route::get('/outward', OutwardPage::class)->name('outward');
            Route::get('/adjustments', AdjustmentsPage::class)->name('adjustments');
        });

        Route::prefix('accounts')->name('accounts.')->middleware('permission:accounts.view')->group(function () {
            Route::get('/receivables', ReceivablesPage::class)->name('receivables');
            Route::get('/receipts', ReceiptsPage::class)->name('receipts');
            Route::get('/notes', NotesPage::class)->name('notes');
        });

        // Legacy redirects
        Route::redirect('/stock', '/ops/inventory/stock')->name('stock');
        Route::redirect('/inward', '/ops/inventory/inward')->name('inward');
        Route::redirect('/outward', '/ops/inventory/outward')->name('outward');
        Route::redirect('/receivables', '/ops/accounts/receivables')->name('receivables');
        Route::redirect('/receipts', '/ops/accounts/receipts')->name('receipts');
        Route::redirect('/notes', '/ops/accounts/notes')->name('notes');
    });

    Route::prefix('control')->name('control.')->group(function () {
        Route::get('/masters', MastersHubPage::class)
            ->middleware('permission:masters.view')->name('masters');
        Route::get('/users', UsersRolesPage::class)
            ->middleware('permission:users.view')->name('users');
        Route::get('/audit', fn () => redirect()->route('control.users', ['tab' => 'audit']))
            ->middleware('permission:audit.view')->name('audit');
        Route::get('/settings', fn () => app(ShellController::class)->placeholder(request(), 'CONTROL', 'Settings'))
            ->middleware('permission:settings.view')->name('settings');
    });

    Route::prefix('portal')->name('portal.')->middleware('portal')->group(function () {
        Route::get('/', PortalTodayPage::class)->name('today');
        Route::get('/dashboard', PortalHomePage::class)->name('home');
        Route::get('/meet-new', PortalMeetNewPage::class)
            ->middleware('permission:customers.create')->name('meet-new');
        Route::get('/meet/{lead}/visit', PortalMeetVisitPage::class)
            ->middleware('permission:visits.create')->name('meet.visit');
        Route::get('/onboarding/{lead}', OnboardingWizard::class)
            ->middleware('permission:customers.create')->name('onboarding');
        Route::get('/customers', PortalCustomersPage::class)
            ->middleware('permission:customers.view')->name('customers');
        Route::get('/customers/{customer}/collect-payment', PortalCollectPaymentPage::class)
            ->middleware('permission:customers.view')->name('customers.collect');
        Route::get('/customers/{customer}/relationship', PortalRelationshipVisitPage::class)
            ->middleware('permission:visits.create')->name('customers.relationship');
        Route::get('/customers/{customer}', PortalCustomerShow::class)
            ->middleware('permission:customers.view')->name('customers.show');
        Route::get('/visits', PortalVisitsPage::class)
            ->middleware('permission:visits.view')->name('visits');
        Route::get('/follow-ups', PortalFollowUpsPage::class)
            ->middleware('permission:visits.view')->name('followups');
        Route::get('/orders', PortalOrdersPage::class)
            ->middleware('permission:orders.view')->name('orders');
        Route::get('/orders/create', PortalOrderCreate::class)
            ->middleware('permission:orders.create')->name('orders.create');
        Route::get('/orders/{order}', PortalOrderShow::class)
            ->middleware('permission:orders.view')->name('orders.show');
        Route::get('/targets', PortalTargetsPage::class)
            ->middleware('permission:targets.view')->name('targets');
        Route::get('/notifications', PortalNotificationsPage::class)->name('notifications');
        // Legacy alias used by older nav links
        Route::redirect('/leads', '/portal/meet-new')->name('leads');
    });
});

Route::prefix('buyer')->name('buyer.')->group(function () {
    Route::get('/login', BuyerLoginPage::class)->name('login');

    Route::post('/logout', function () {
        Auth::guard('buyer')->logout();
        request()->session()->regenerateToken();

        return redirect()->route('buyer.login');
    })->name('logout');

    Route::middleware(['auth:buyer', 'buyer.active'])->group(function () {
        Route::get('/', BuyerHomePage::class)->name('home');
        Route::get('/orders', BuyerOrdersPage::class)->name('orders');
        Route::get('/orders/create', BuyerOrderCreatePage::class)->name('orders.create');
        Route::get('/outstanding', BuyerOutstandingPage::class)->name('outstanding');
        Route::get('/products', BuyerProductsPage::class)->name('products');
    });
});

require __DIR__.'/auth.php';
