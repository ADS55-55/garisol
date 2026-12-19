<?php

use App\Http\Controllers\Buyer\BuyerFileController;
use App\Http\Controllers\Control\DocumentDownloadController;
use App\Http\Controllers\Hr\PayslipController;
use App\Http\Controllers\Ops\DeliveryChallanController;
use App\Http\Controllers\Ops\GatePassController;
use App\Http\Controllers\Ops\TaxInvoicePrintController;
use App\Http\Controllers\OwnedDocumentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Reports\ReportExportController;
use App\Http\Controllers\ShellController;
use App\Livewire\Accounts\ChequesPage;
use App\Livewire\Accounts\GstPage;
use App\Livewire\Accounts\JournalPage;
use App\Livewire\Accounts\LedgerPage;
use App\Livewire\Accounts\TallyPage;
use App\Livewire\Buyer\BuyerDocumentsPage;
use App\Livewire\Buyer\BuyerHomePage;
use App\Livewire\Buyer\BuyerInvoicesPage;
use App\Livewire\Buyer\BuyerLedgerPage;
use App\Livewire\Buyer\BuyerLoginPage;
use App\Livewire\Buyer\BuyerOrderCreatePage;
use App\Livewire\Buyer\BuyerOrderShow;
use App\Livewire\Buyer\BuyerOrdersPage;
use App\Livewire\Buyer\BuyerOutstandingPage;
use App\Livewire\Buyer\BuyerProductsPage;
use App\Livewire\Command\ApprovalDetailPage;
use App\Livewire\Command\ApprovalsPage;
use App\Livewire\Command\CollectionsPage;
use App\Livewire\Command\InboxPage;
use App\Livewire\Command\IntelligencePage;
use App\Livewire\Command\InventoryViewPage;
use App\Livewire\Command\OverviewPage;
use App\Livewire\Command\PerformanceBoardPage;
use App\Livewire\Command\SalesAnalysisPage;
use App\Livewire\Command\TargetsPage;
use App\Livewire\Control\AuditLogPage;
use App\Livewire\Control\EntitiesPage;
use App\Livewire\Control\IntegrationsPage;
use App\Livewire\Control\MasterDetailPage;
use App\Livewire\Control\Masters\ProductHierarchyPage;
use App\Livewire\Control\MastersHubPage;
use App\Livewire\Control\SettingsPage;
use App\Livewire\Control\UsersRolesPage;
use App\Livewire\Crm\CrmCustomersPage;
use App\Livewire\Crm\Customer360;
use App\Livewire\Crm\CustomerBuyerLoginPage;
use App\Livewire\Crm\CustomersIndex;
use App\Livewire\Crm\FollowUpsBoard;
use App\Livewire\Crm\LeadsPage;
use App\Livewire\Crm\OnboardingWizard;
use App\Livewire\Crm\PipelinePage;
use App\Livewire\Crm\PriceListsPage;
use App\Livewire\Crm\SalesTeamPage;
use App\Livewire\Crm\VisitFeedPage;
use App\Livewire\Crm\VisitReportsPage;
use App\Livewire\Delivery\DeliveryHomePage;
use App\Livewire\Hr\AttendancePage;
use App\Livewire\Hr\DashboardPage;
use App\Livewire\Hr\DocumentsPage;
use App\Livewire\Hr\EmployeesPage;
use App\Livewire\Hr\ExitsPage;
use App\Livewire\Hr\LeavePage;
use App\Livewire\Hr\MePage;
use App\Livewire\Hr\PayrollPage;
use App\Livewire\Hr\SetupPage;
use App\Livewire\Hr\StatutoryPage;
use App\Livewire\Inventory\AlertsPage;
use App\Livewire\Inventory\BatchesPage;
use App\Livewire\Inventory\QuarantinePage;
use App\Livewire\Inventory\CreatePurchaseOrderPage;
use App\Livewire\Inventory\PurchaseOrderShow;
use App\Livewire\Inventory\PurchaseOrdersPage;
use App\Livewire\Inventory\ReturnsPage;
use App\Livewire\Inventory\SampleShow;
use App\Livewire\Inventory\SamplesPage;
use App\Livewire\Ops\AdjustmentsPage;
use App\Livewire\Ops\CurrentStockPage;
use App\Livewire\Ops\DeliveryBoardPage;
use App\Livewire\Ops\DispatchCreatePage;
use App\Livewire\Ops\DispatchHistoryPage;
use App\Livewire\Ops\DispatchPickPage;
use App\Livewire\Ops\DispatchQueuePage;
use App\Livewire\Ops\GrnInwardPage;
use App\Livewire\Ops\InvoiceCreatePage;
use App\Livewire\Ops\InvoiceDetailPage;
use App\Livewire\Ops\InvoicesIndexPage;
use App\Livewire\Ops\InvoiceFromOrderPage;
use App\Livewire\Ops\InvoicingQueuePage;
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
use App\Livewire\Reports\LibraryPage;
use App\Livewire\Reports\ScheduledPage;
use App\Livewire\Reports\ViewerPage;
use App\Support\Navigation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    $soon = static function (string $workspace, string $title, string $description) {
        return static function () use ($workspace, $title, $description) {
            return app(ShellController::class)->placeholder(request(), $workspace, $title, $description);
        };
    };

    $forward = static function (string $target) {
        return static function () use ($target) {
            return redirect()->route($target, request()->query(), 301);
        };
    };

    Route::get('/dashboard', function () {
        return redirect()->route(Navigation::homeRoute(auth()->user()));
    })->name('dashboard');

    Route::redirect('/masters', '/control/masters')->name('admin.masters');
    Route::redirect('/users', '/control/users')->name('admin.users');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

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
        Route::get('/inbox', InboxPage::class)->name('inbox');
        Route::get('/sales-analysis', SalesAnalysisPage::class)->name('sales-analysis');
        Route::get('/collections', CollectionsPage::class)->name('collections');
        Route::get('/inventory', InventoryViewPage::class)->middleware('permission:inventory.view')->name('inventory');
        Route::get('/intelligence', IntelligencePage::class)->name('intelligence');
    });

    Route::prefix('crm')->name('crm.')->group(function () {
        Route::get('/customers', CrmCustomersPage::class)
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
        Route::get('/pricelists', fn () => redirect()->route('control.pricing.buyer'))
            ->name('pricelists');
        Route::get('/visit-reports', VisitReportsPage::class)
            ->middleware('permission:visits.view')->name('visit-reports');
    });

    Route::prefix('ops')->name('ops.')->group(function () use ($forward) {
        Route::get('/orders', OrdersIndexPage::class)
            ->middleware('permission:orders.view')->name('orders');
        Route::get('/orders/create', OrdersCreatePage::class)
            ->middleware('permission:orders.create')->name('orders.create');
        Route::get('/orders/{order}', OrderDetailPage::class)
            ->middleware('permission:orders.view')->name('orders.show');
        Route::get('/dispatch', DispatchQueuePage::class)
            ->middleware('permission:dispatch.view')->name('dispatch');
        Route::get('/dispatch/new', DispatchPickPage::class)
            ->middleware('permission:dispatch.create')->name('dispatch.pick');
        Route::get('/dispatch/orders/{order}', DispatchCreatePage::class)
            ->middleware('permission:dispatch.create')->name('dispatch.create');
        Route::get('/samples/{sample}/note', \App\Http\Controllers\Ops\SampleDeliveryNoteController::class)
            ->middleware('permission:dispatch.view')->name('sample-note');
        Route::get('/samples/{sample}/note/pdf', [\App\Http\Controllers\Ops\SampleDeliveryNoteController::class, 'pdf'])
            ->middleware('permission:dispatch.view')->name('sample-note.pdf');
        Route::get('/dispatch/{dispatch}/challan', DeliveryChallanController::class)
            ->middleware('permission:dispatch.view')->name('dispatch.challan');
        Route::get('/dispatch/{dispatch}/challan/pdf', [DeliveryChallanController::class, 'pdf'])
            ->middleware('permission:dispatch.view')->name('dispatch.challan.pdf');
        Route::get('/dispatch/{dispatch}/gate-pass', GatePassController::class)
            ->middleware('permission:dispatch.view')->name('dispatch.gate-pass');
        Route::get('/dispatch/{dispatch}/gate-pass/pdf', [GatePassController::class, 'pdf'])
            ->middleware('permission:dispatch.view')->name('dispatch.gate-pass.pdf');
        Route::get('/invoices', InvoicesIndexPage::class)
            ->middleware('permission:invoices.view')->name('invoices');
        Route::get('/invoices/create/{dispatch}', InvoiceCreatePage::class)
            ->middleware('permission:invoices.create')->name('invoices.create');
        Route::get('/invoices/{invoice}', InvoiceDetailPage::class)
            ->middleware('permission:invoices.view')->name('invoices.show');
        Route::get('/invoices/{invoice}/print', TaxInvoicePrintController::class)
            ->middleware('permission:invoices.view')->name('invoices.print');
        Route::get('/invoices/{invoice}/pdf', [TaxInvoicePrintController::class, 'pdf'])
            ->middleware('permission:invoices.view')->name('invoices.pdf');
        Route::get('/invoicing', InvoicingQueuePage::class)
            ->middleware('permission:invoices.view')->name('invoicing');
        Route::get('/invoicing/{order}', InvoiceFromOrderPage::class)
            ->middleware('permission:invoices.view')->name('invoicing.order');
        Route::get('/dispatch-history', DispatchHistoryPage::class)
            ->middleware('permission:dispatch.view')->name('dispatch-history');
        Route::get('/deliveries', DeliveryBoardPage::class)
            ->middleware('permission:dispatch.view')->name('deliveries');

        // Previous inventory and accounts URLs. Names stay so older route() calls still resolve.
        Route::get('/inventory/stock', $forward('inv.stock'))->name('inventory.stock');
        Route::get('/inventory/inward', $forward('inv.inward'))->name('inventory.inward');
        Route::get('/inventory/outward', $forward('inv.outward'))->name('inventory.outward');
        Route::get('/inventory/adjustments', $forward('inv.adjustments'))->name('inventory.adjustments');
        Route::get('/accounts/receivables', $forward('accounts.receivables'))->name('accounts.receivables');
        Route::get('/accounts/receipts', $forward('accounts.receipts'))->name('accounts.receipts');
        Route::get('/accounts/notes', $forward('accounts.notes'))->name('accounts.notes');
        Route::get('/stock', $forward('inv.stock'))->name('stock');
        Route::get('/inward', $forward('inv.inward'))->name('inward');
        Route::get('/outward', $forward('inv.outward'))->name('outward');
        Route::get('/receivables', $forward('accounts.receivables'))->name('receivables');
        Route::get('/receipts', $forward('accounts.receipts'))->name('receipts');
        Route::get('/notes', $forward('accounts.notes'))->name('notes');
    });

    Route::prefix('inv')->name('inv.')->middleware('permission:inventory.view')->group(function () {
        Route::get('/stock', CurrentStockPage::class)->name('stock');
        Route::get('/stock/{product}', \App\Livewire\Ops\StockDetailPage::class)->name('stock.show');
        Route::get('/quarantine', QuarantinePage::class)->name('quarantine');
        Route::get('/batches', BatchesPage::class)->name('batches');
        Route::get('/alerts', AlertsPage::class)->name('alerts');
        Route::get('/inward', GrnInwardPage::class)->name('inward');
        Route::get('/purchase-orders', PurchaseOrdersPage::class)->name('purchase-orders');
        Route::get('/purchase-orders/create', CreatePurchaseOrderPage::class)->name('purchase-orders.create');
        Route::get('/purchase-orders/{order}', PurchaseOrderShow::class)->name('purchase-orders.show');
        Route::get('/outward', OutwardPage::class)->name('outward');
        Route::get('/returns', ReturnsPage::class)->name('returns');
        Route::get('/adjustments', AdjustmentsPage::class)->name('adjustments');
        Route::get('/samples', SamplesPage::class)->name('samples');
        Route::get('/samples/issued', SamplesPage::class)->name('samples.issued');
        Route::get('/samples/{sample}', SampleShow::class)->name('samples.show');
    });

    Route::prefix('accounts')->name('accounts.')->middleware('permission:accounts.view')->group(function () {
        Route::get('/receivables', ReceivablesPage::class)->name('receivables');
        Route::get('/receivables/balances', \App\Livewire\Ops\ReceivablesBookPage::class)->name('receivables.book');
        Route::get('/receivables/collect', \App\Livewire\Ops\RecordCollectionPage::class)->name('receivables.collect');
        Route::get('/receivables/history', \App\Livewire\Ops\CollectionHistoryPage::class)->name('receivables.history');
        Route::get('/payables', \App\Livewire\Accounts\PayablesPage::class)->name('payables');
        Route::get('/payables/balances', \App\Livewire\Accounts\PayablesBookPage::class)->name('payables.book');
        Route::get('/payables/grn', \App\Livewire\Accounts\PayGrnPage::class)->name('payables.grn');
        Route::get('/payables/sundry', \App\Livewire\Accounts\PaySundryPage::class)->name('payables.sundry');
        Route::get('/payables/history', \App\Livewire\Accounts\PaymentHistoryPage::class)->name('payables.history');
        Route::get('/receipts', ReceiptsPage::class)->name('receipts');
        Route::get('/cheques', ChequesPage::class)->name('cheques');
        Route::get('/notes', NotesPage::class)->name('notes');
        Route::get('/notes/raise', \App\Livewire\Accounts\RaiseNotePage::class)->name('notes.raise');
        Route::get('/notes/history', \App\Livewire\Accounts\NoteHistoryPage::class)->name('notes.history');
        Route::get('/ledger', LedgerPage::class)->name('ledger');
        Route::get('/journals', JournalPage::class)->name('journals');
        Route::get('/gst', GstPage::class)->name('gst');
        Route::get('/trial-balance', \App\Livewire\Accounts\TrialBalancePage::class)->name('trial-balance');
        Route::get('/tally', TallyPage::class)->name('tally');
    });

    Route::prefix('control')->name('control.')->group(function () {
        Route::get('/masters', MastersHubPage::class)
            ->middleware('permission:masters.view')->name('masters');
        Route::get('/masters/products', ProductHierarchyPage::class)
            ->middleware('permission:masters.view')->name('masters.products');
        Route::redirect('/masters/suppliers', '/control/entities');
        Route::get('/masters/{master}', MasterDetailPage::class)
            ->middleware('permission:masters.view')
            ->where('master', 'chemgroups|uom|warehouses|terms|expenses|grading|prices|series|leadsources|org|trials|hsn|accounts')
            ->name('masters.show');
        Route::get('/pricing/buyer', PriceListsPage::class)
            ->middleware('permission:masters.view')->name('pricing.buyer');
        Route::get('/pricing/supplier', \App\Livewire\Control\SupplierPricingPage::class)
            ->middleware('permission:masters.view')->name('pricing.supplier');
        Route::get('/entities', EntitiesPage::class)
            ->middleware('permission:masters.view')->name('entities');
        Route::get('/entities/{supplier}', \App\Livewire\Control\SupplierShow::class)
            ->middleware('permission:masters.view')->name('entities.show');
        Route::get('/customers', CustomersIndex::class)
            ->middleware('permission:customers.view')->name('customers');
        Route::get('/customers/{customer}', Customer360::class)
            ->middleware('permission:customers.view')->name('customers.show');
        Route::get('/users', UsersRolesPage::class)
            ->middleware('permission:users.view')->name('users');
        Route::get('/audit', AuditLogPage::class)
            ->middleware('permission:audit.view')->name('audit');
        Route::get('/settings', SettingsPage::class)
            ->middleware('permission:settings.view')->name('settings');
        Route::get('/integrations', IntegrationsPage::class)
            ->middleware('permission:settings.view')->name('integrations');
        Route::get('/documents/{document}', DocumentDownloadController::class)
            ->middleware('permission:masters.view|inventory.view')->name('documents.download');
    });

    Route::get('/me', MePage::class)->name('me.home');
    Route::get('/me/payslips/{line}', PayslipController::class)->name('me.payslips');
    Route::get('/files/documents/{document}', OwnedDocumentController::class)->name('files.documents');

    Route::get('/delivery', DeliveryHomePage::class)->name('delivery.home');
    Route::get('/delivery/{dispatch}', DeliveryHomePage::class)->name('delivery.show');

    Route::prefix('hr')->name('hr.')->middleware('permission:hr.view')->group(function () {
        Route::get('/', DashboardPage::class)->name('dashboard');
        Route::get('/employees', EmployeesPage::class)->name('employees');
        Route::get('/attendance', AttendancePage::class)->name('attendance');
        Route::get('/leave', LeavePage::class)->name('leave');
        Route::get('/payroll', PayrollPage::class)->middleware('permission:hr.salary.view')->name('payroll');
        Route::get('/statutory', StatutoryPage::class)->middleware('permission:hr.salary.view')->name('statutory');
        Route::get('/exits', ExitsPage::class)->name('exits');
        Route::get('/documents', DocumentsPage::class)->name('documents');
        Route::get('/setup', SetupPage::class)->name('setup');
    });

    Route::prefix('reports')->name('reports.')->middleware('permission:reports.view')->group(function () {
        Route::get('/', LibraryPage::class)->name('index');
        Route::get('/scheduled', ScheduledPage::class)->name('scheduled');
        Route::get('/sales', LibraryPage::class)->name('sales');
        Route::get('/collections', LibraryPage::class)->name('collections');
        Route::get('/inventory', LibraryPage::class)->name('inventory');
        Route::get('/invoicing', LibraryPage::class)->name('invoicing');
        Route::get('/hr', LibraryPage::class)->name('hr');
        Route::get('/management', LibraryPage::class)->name('management');
        Route::get('/{key}/export/{format}', ReportExportController::class)->name('export');
        Route::get('/{key}', ViewerPage::class)->name('show');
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
        Route::get('/orders/{order}', BuyerOrderShow::class)->name('orders.show');
        Route::get('/invoices', BuyerInvoicesPage::class)->name('invoices');
        Route::get('/invoices/{invoice}/pdf', [BuyerFileController::class, 'invoice'])->name('invoices.pdf');
        Route::get('/outstanding', BuyerOutstandingPage::class)->name('outstanding');
        Route::get('/ledger', BuyerLedgerPage::class)->name('ledger');
        Route::get('/ledger/{format}', [BuyerFileController::class, 'ledger'])->whereIn('format', ['pdf', 'excel'])->name('ledger.pdf');
        Route::get('/products', BuyerProductsPage::class)->name('products');
        Route::get('/products/{product}/{kind}', [BuyerFileController::class, 'product'])->whereIn('kind', ['msds', 'spec'])->name('products.file');
        Route::get('/documents', BuyerDocumentsPage::class)->name('documents');
        Route::get('/documents/{upload}', [BuyerFileController::class, 'upload'])->name('uploads.download');
    });
});

require __DIR__.'/auth.php';
