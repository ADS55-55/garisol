<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\LeadStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\VisitOutcome;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;

class PipelineService
{
    /**
     * @return list<array{key:string,label:string,count:int,value:float,cards:list<array<string,mixed>>}>
     */
    public function columns(User $user): array
    {
        $columns = [
            'lead' => ['key' => 'lead', 'label' => 'Lead', 'count' => 0, 'value' => 0.0, 'cards' => []],
            'contacted' => ['key' => 'contacted', 'label' => 'Contacted', 'count' => 0, 'value' => 0.0, 'cards' => []],
            'quoted' => ['key' => 'quoted', 'label' => 'Quoted', 'count' => 0, 'value' => 0.0, 'cards' => []],
            'negotiating' => ['key' => 'negotiating', 'label' => 'Negotiating', 'count' => 0, 'value' => 0.0, 'cards' => []],
            'ordered' => ['key' => 'ordered', 'label' => 'Order Placed', 'count' => 0, 'value' => 0.0, 'cards' => []],
            'invoiced' => ['key' => 'invoiced', 'label' => 'Invoiced', 'count' => 0, 'value' => 0.0, 'cards' => []],
            'collected' => ['key' => 'collected', 'label' => 'Collected', 'count' => 0, 'value' => 0.0, 'cards' => []],
        ];

        $leads = Lead::query()
            ->ownedBy($user)
            ->whereIn('status', [LeadStatus::OPEN, LeadStatus::CONVERTING])
            ->with(['metBy', 'visits' => fn ($q) => $q->latest('visit_date')])
            ->withCount('visits')
            ->get();

        foreach ($leads as $lead) {
            $stage = $this->leadStage($lead);
            $card = [
                'type' => 'lead',
                'id' => $lead->id,
                'title' => $lead->company_name,
                'subtitle' => $lead->city.' · '.$lead->contact_name,
                'owner' => $lead->metBy?->name,
                'value' => 0.0,
                'url' => route('crm.leads'),
                'meta' => $lead->status->value,
            ] + $this->stageMeta($lead);
            $columns[$stage]['cards'][] = $card;
            $columns[$stage]['count']++;
        }

        $customers = Customer::query()
            ->ownedBy($user)
            ->with([
                'owner',
                'visits' => fn ($q) => $q->latest('visit_date')->limit(1),
                'salesOrders' => fn ($q) => $q->where('status', '!=', SalesOrderStatus::CANCELLED),
                'invoices' => fn ($q) => $q->where('status', '!=', InvoiceStatus::CANCELLED),
            ])
            ->get();

        foreach ($customers as $customer) {
            $stage = $this->customerStage($customer);
            $value = (float) $customer->salesOrders->sum('grand_total');
            if ($value <= 0) {
                $value = (float) $customer->credit_limit;
            }
            $card = [
                'type' => 'customer',
                'id' => $customer->id,
                'title' => $customer->name,
                'subtitle' => $customer->customer_code.' · '.$customer->city,
                'owner' => $customer->owner?->name,
                'value' => $value,
                'url' => route('crm.customers.show', $customer),
                'meta' => $customer->status->value,
            ] + $this->stageMeta($customer);
            $columns[$stage]['cards'][] = $card;
            $columns[$stage]['count']++;
            $columns[$stage]['value'] += $value;
        }

        $previous = null;
        foreach ($columns as &$column) {
            $column['conversion'] = $previous && $previous > 0
                ? round($column['count'] / $previous * 100, 1)
                : null;
            $previous = $column['count'];
        }
        unset($column);

        return array_values($columns);
    }

    private function stageMeta($record, string $dateField = 'created_at'): array
    {
        $since = $record->visits->first()?->visit_date ?? $record->{$dateField};
        $days = $since ? (int) \Illuminate\Support\Carbon::parse($since)->diffInDays(now()) : 0;

        return ['days' => $days, 'stalled' => $days >= 14];
    }

    private function leadStage(Lead $lead): string
    {
        if ((int) $lead->visits_count === 0) {
            return 'lead';
        }

        $latest = $lead->visits->first();
        $outcome = $latest?->outcome;

        if ($outcome === VisitOutcome::NEEDS_QUOTE) {
            return 'quoted';
        }

        if ($outcome === VisitOutcome::NEGOTIATING) {
            return 'negotiating';
        }

        if ($outcome === VisitOutcome::ORDER_PLACED) {
            return 'ordered';
        }

        return 'contacted';
    }

    private function customerStage(Customer $customer): string
    {
        $invoices = $customer->invoices;
        if ($invoices->contains(fn ($inv) => $inv->status === InvoiceStatus::PAID)) {
            return 'collected';
        }

        if ($invoices->isNotEmpty()) {
            return 'invoiced';
        }

        $orders = $customer->salesOrders;
        if ($orders->isNotEmpty()) {
            return 'ordered';
        }

        $latest = $customer->visits->first();
        $outcome = $latest?->outcome;
        if ($outcome === VisitOutcome::NEEDS_QUOTE) {
            return 'quoted';
        }

        if ($outcome === VisitOutcome::NEGOTIATING) {
            return 'negotiating';
        }

        if ($latest) {
            return 'contacted';
        }

        return 'lead';
    }
}
