<?php

namespace App\Livewire\Portal;

use App\Enums\CustomerPriceStatus;
use App\Enums\InvoiceStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\SalesOrder;
use App\Models\Visit;
use App\Services\ReceivablesService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Customer')]
class PortalCustomerShow extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public Customer $customer;

    #[Url]
    public string $tab = 'profile';

    public function mount(Customer $customer): void
    {
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
        $this->authorize('view', $customer);
        $this->customer = $customer;
    }

    public function setTab(string $tab): void
    {
        $allowed = ['profile', 'prices', 'orders', 'invoices', 'visits'];
        abort_unless(in_array($tab, $allowed, true), 404);
        $this->tab = $tab;
        $this->resetPage();
    }

    public function render(ReceivablesService $receivables)
    {
        // Re-verify ownership on every render (leak test)
        $this->authorize('view', $this->customer);
        $this->customer->loadMissing('grade');
        $ledger = $receivables->customerLedger($this->customer);
        $outstanding = $ledger === [] ? 0 : (float) $ledger[array_key_last($ledger)]['balance'];
        $overdue = Invoice::query()
            ->where('customer_id', $this->customer->id)
            ->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED])
            ->whereDate('due_date', '<', now()->toDateString())
            ->get()
            ->sum(fn (Invoice $invoice) => $invoice->balance);
        $lastVisit = $this->customer->visits()->latest('visit_date')->first();
        $lastOrder = $this->customer->salesOrders()->latest('order_date')->first();

        $prices = collect();
        $orders = collect();
        $invoices = collect();
        $visits = collect();

        if ($this->tab === 'prices') {
            $prices = $this->customer->prices()
                ->where('status', CustomerPriceStatus::ACTIVE)
                ->with('product')
                ->latest()
                ->paginate($this->perPage);
        }

        if ($this->tab === 'orders') {
            $orders = SalesOrder::query()
                ->where('customer_id', $this->customer->id)
                ->ownedBy(auth()->user())
                ->latest('order_date')
                ->paginate($this->perPage);

            foreach ($orders as $order) {
                $this->authorize('view', $order);
            }
        }

        if ($this->tab === 'invoices') {
            $invoices = Invoice::query()
                ->where('customer_id', $this->customer->id)
                ->ownedBy(auth()->user())
                ->with('allocations')
                ->latest('invoice_date')
                ->paginate($this->perPage);

            foreach ($invoices as $invoice) {
                $this->authorize('view', $invoice);
            }
        }

        if ($this->tab === 'visits') {
            // All visits on owned customer; Policy re-checks each row (owner / by / assignee).
            $visits = Visit::query()
                ->where('customer_id', $this->customer->id)
                ->with('by')
                ->latest('visit_date')
                ->paginate($this->perPage);

            foreach ($visits as $visit) {
                $this->authorize('view', $visit);
            }
        }

        return view('livewire.portal.customer-show', [
            'outstanding' => $outstanding,
            'overdue' => $overdue,
            'lastVisit' => $lastVisit,
            'lastOrder' => $lastOrder,
            'prices' => $prices,
            'orders' => $orders,
            'invoices' => $invoices,
            'visits' => $visits,
        ])->layoutData(['title' => $this->customer->name]);
    }
}
