<?php

namespace App\Livewire\Ops;

use App\Enums\InvoiceStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Services\ReceivablesService;
use App\Support\SimpleXlsx;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.garrisol')]
#[Title('Receivables')]
class ReceivablesPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'ACCOUNTS';

    #[Url]
    public string $groupBy = 'customer';

    public string $search = '';

    public string $grade = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
    }

    public function setGroup(string $group): void
    {
        $this->groupBy = in_array($group, ['customer', 'salesperson'], true) ? $group : 'customer';
    }

    public function openLedger(int $customerId)
    {
        return $this->redirect(route('accounts.ledger', ['customer' => $customerId]), navigate: true);
    }

    public function export(ReceivablesService $receivables): StreamedResponse
    {
        $packed = $this->pack($receivables);
        $rows = [];
        foreach ($packed['rows'] as $row) {
            $rows[] = [
                $row['label'],
                $row['owner'] ?? '',
                $row['grade'] ?? '',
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
            ['Name', 'Salesperson', 'Grade', '0-15', '16-30', '31-60', '60+', 'Outstanding', 'Oldest overdue', 'Bounces'],
            $rows,
        );

        return response()->streamDownload(fn () => print ($binary), 'receivables.xlsx');
    }

    public function render(ReceivablesService $receivables)
    {
        return view('livewire.ops.receivables-page', $this->pack($receivables))
            ->layoutData(['workspace' => $this->workspace, 'title' => 'Receivables']);
    }

    /**
     * @return array<string, mixed>
     */
    private function pack(ReceivablesService $receivables): array
    {
        $summary = $receivables->summary();
        $rows = $receivables->ageing($this->groupBy);
        $ids = $rows->pluck('customer_id')->filter()->all();
        $customers = Customer::query()->with(['grade', 'owner'])->whereIn('id', $ids)->get()->keyBy('id');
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
            $row['owner'] = $customer?->owner?->name ?? ($row['label'] ?? '');
            $row['grade'] = $customer?->grade?->code;
            $row['bounces'] = (int) ($customer?->bounced_count ?? 0);
            $row['oldest'] = $first ? $first->invoice_number.' · '.$days.' days' : '—';
            $row['customer_count'] = 1;

            return $row;
        });

        if ($this->search !== '') {
            $term = mb_strtolower($this->search);
            $rows = $rows->filter(fn (array $row) => str_contains(mb_strtolower($row['label'].' '.($row['owner'] ?? '')), $term))->values();
        }
        if ($this->grade !== '') {
            $rows = $rows->filter(fn (array $row) => ($row['grade'] ?? '') === $this->grade)->values();
        }

        $buckets = [
            'b0_15' => (float) $rows->sum('b0_15'),
            'b16_30' => (float) $rows->sum('b16_30'),
            'b31_60' => (float) $rows->sum('b31_60'),
            'b60' => (float) $rows->sum('b60'),
        ];
        $outstanding = array_sum($buckets);
        $overdueCustomers = $rows->filter(fn (array $row) => ($row['b60'] ?? 0) > 0 || ($row['bounces'] ?? 0) > 0)->values();

        return [
            'summary' => $summary,
            'rows' => $rows,
            'buckets' => $buckets,
            'bucketOutstanding' => $outstanding,
            'overdueCustomers' => $overdueCustomers,
            'grades' => $customers->pluck('grade.code')->filter()->unique()->sort()->values(),
        ];
    }
}
