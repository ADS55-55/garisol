<?php

namespace App\Livewire;

use App\Enums\UserType;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\User;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $q = '';

    public bool $open = false;

    public function render()
    {
        $hits = [];
        $user = auth()->user();
        $term = trim($this->q);
        if ($user && $this->open && strlen($term) >= 2) {
            $like = '%'.$term.'%';
            $own = in_array($user->user_type, [UserType::AGENT, UserType::IN_HOUSE_SALES], true);

            if ($user->can('customers.view')) {
                foreach (Customer::query()->when($own, fn ($q) => $q->where('owner_id', $user->id))->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('customer_code', 'like', $like))->limit(5)->get() as $row) {
                    $hits[] = ['kind' => 'Customer', 'label' => $row->name, 'hint' => $row->customer_code, 'url' => route('crm.customers.show', $row)];
                }
            }
            if ($user->can('visits.view') || $user->can('customers.view')) {
                foreach (Lead::query()->when($own, fn ($q) => $q->where('met_by_id', $user->id))->where('company_name', 'like', $like)->limit(5)->get() as $row) {
                    $hits[] = ['kind' => 'Lead', 'label' => $row->company_name, 'hint' => $row->city, 'url' => route('crm.leads')];
                }
            }
            if ($user->can('orders.view') || $user->can('inventory.view') || $user->can('masters.view')) {
                foreach (Product::query()->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('item_code', 'like', $like))->limit(5)->get() as $row) {
                    $hits[] = ['kind' => 'Product', 'label' => $row->name, 'hint' => $row->item_code, 'url' => route('inv.stock', ['q' => $row->item_code])];
                }
            }
            if ($user->can('orders.view')) {
                foreach (SalesOrder::query()->when($own, fn ($q) => $q->where('owner_id', $user->id))->where('so_number', 'like', $like)->limit(5)->get() as $row) {
                    $hits[] = ['kind' => 'Order', 'label' => $row->so_number, 'hint' => '', 'url' => route('ops.orders.show', $row)];
                }
            }
            if ($user->can('invoices.view')) {
                foreach (Invoice::query()->when($own, fn ($q) => $q->whereHas('salesOrder', fn ($o) => $o->where('owner_id', $user->id)))->where('invoice_number', 'like', $like)->limit(5)->get() as $row) {
                    $hits[] = ['kind' => 'Invoice', 'label' => $row->invoice_number, 'hint' => '', 'url' => route('ops.invoices.show', $row)];
                }
            }
            if ($user->can('hr.view')) {
                foreach (Employee::query()->where('name', 'like', $like)->limit(5)->get() as $row) {
                    $hits[] = ['kind' => 'Employee', 'label' => $row->name, 'hint' => $row->employee_code, 'url' => route('hr.employees')];
                }
            }
        }

        return view('livewire.global-search', ['hits' => $hits]);
    }
}
