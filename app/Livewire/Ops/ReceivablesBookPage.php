<?php

namespace App\Livewire\Ops;

use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Services\ReceivablesService;
use App\Support\SimpleXlsx;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.garrisol')]
class ReceivablesBookPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    #[Url]
    public string $groupBy = 'customer';

    #[Url]
    public string $sort = 'outstanding';

    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
    }

    public function setGroup(string $group): void
    {
        $this->groupBy = in_array($group, ['customer', 'salesperson'], true) ? $group : 'customer';
    }

    public function setSort(string $sort): void
    {
        $this->sort = in_array($sort, ['outstanding', 'oldest'], true) ? $sort : 'outstanding';
    }

    public function export(ReceivablesService $receivables): StreamedResponse
    {
        $rows = [];
        foreach ($this->pack($receivables)['rows'] as $row) {
            $rows[] = [
                $row['label'],
                $row['owner'] ?? '',
                $row['b0_15'],
                $row['b16_30'],
                $row['b31_60'],
                $row['b60'],
                $row['total'],
                $row['oldest'] ?? '',
                $row['bounces'] ?? 0,
            ];
        }

        $binary = SimpleXlsx::binary(
            ['Customer', 'Salesperson', '0-15', '16-30', '31-60', '60+', 'Outstanding', 'Oldest invoice', 'Bounces'],
            $rows,
        );

        return response()->streamDownload(fn () => print ($binary), 'receivables.xlsx');
    }

    public function render(ReceivablesService $receivables)
    {
        return view('livewire.ops.receivables-book-page', $this->pack($receivables))
            ->layoutData(['workspace' => $this->workspace, 'title' => 'Open balances']);
    }

    /**
     * @return array<string, mixed>
     */
    private function pack(ReceivablesService $receivables): array
    {
        $rows = $receivables->ageing('customer');
        $ids = $rows->pluck('customer_id')->filter()->all();
        $customers = Customer::query()->with('owner')->whereIn('id', $ids)->get()->keyBy('id');
        $oldest = Invoice::query()
            ->whereIn('customer_id', $ids)
            ->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED])
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->get()
            ->groupBy('customer_id');

        $rows = $rows->map(function (array $row) use ($customers, $oldest) {
            $customer = isset($row['customer_id']) ? $customers->get($row['customer_id']) : null;
            $first = $customer ? $oldest->get($customer->id)?->first() : null;
            $days = $first?->due_date ? (int) $first->due_date->startOfDay()->diffInDays(now()->startOfDay()) : null;
            $row['owner'] = $customer?->owner?->name ?? 'Unassigned';
            $row['bounces'] = (int) ($customer?->bounced_count ?? 0);
            $row['oldest_days'] = $days;
            $row['oldest'] = $first ? $first->invoice_number.' · '.$days.' days' : '—';

            return $row;
        });

        $score = fn (array $row) => $this->sort === 'oldest' ? ($row['oldest_days'] ?? -1) : $row['total'];
        $rows = $rows->sortByDesc($score)->values();

        $people = $rows
            ->groupBy(fn (array $row) => $row['owner'] ?: 'Unassigned')
            ->map(function ($group, string $name) use ($score) {
                $group = $group->sortByDesc($score)->values();

                return [
                    'key' => $name,
                    'label' => $name,
                    'total' => round((float) $group->sum('total'), 2),
                    'oldest_days' => (int) ($group->max('oldest_days') ?? -1),
                    'count' => $group->count(),
                    'top' => $group->first()['label'] ?? '',
                    'customers' => $group,
                ];
            })
            ->sortByDesc(fn (array $person) => $this->sort === 'oldest' ? $person['oldest_days'] : $person['total'])
            ->values();

        $visible = $rows;
        if ($this->groupBy === 'customer' && $this->search !== '') {
            $term = mb_strtolower($this->search);
            $visible = $visible->filter(fn (array $row) => str_contains(mb_strtolower($row['label'].' '.($row['owner'] ?? '')), $term))->values();
        }

        if ($this->groupBy === 'salesperson' && $this->search !== '') {
            $term = mb_strtolower($this->search);
            $people = $people->map(function (array $person) use ($term, $score) {
                if (str_contains(mb_strtolower($person['label']), $term)) {
                    return $person;
                }
                $customers = $person['customers']->filter(fn (array $row) => str_contains(mb_strtolower($row['label']), $term))->sortByDesc($score)->values();
                if ($customers->isEmpty()) {
                    return null;
                }
                $person['customers'] = $customers;
                $person['count'] = $customers->count();
                $person['total'] = round((float) $customers->sum('total'), 2);
                $person['oldest_days'] = (int) ($customers->max('oldest_days') ?? -1);
                $person['top'] = $customers->first()['label'] ?? '';

                return $person;
            })->filter()->sortByDesc(fn (array $person) => $this->sort === 'oldest' ? $person['oldest_days'] : $person['total'])->values();
            $visible = $people->flatMap(fn (array $person) => $person['customers'])->values();
        }

        return [
            'rows' => $visible,
            'people' => $people,
        ];
    }
}
