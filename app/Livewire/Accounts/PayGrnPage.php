<?php

namespace App\Livewire\Accounts;

use App\Enums\PaymentMode;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierPaymentLine;
use App\Services\PayablesService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.garrisol')]
class PayGrnPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    public ?int $supplierId = null;

    /** @var list<int> */
    public array $grnIds = [];

    /** @var array<int|string, string> */
    public array $received = [];

    public string $amount = '';

    public string $mode = 'NEFT';

    public string $paidOn = '';

    public string $reference = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.create'), 403);
        $this->paidOn = now()->toDateString();
        $supplier = request()->integer('supplier');
        if ($supplier > 0) {
            $this->supplierId = $supplier;
        }
    }

    public function updatedSupplierId(): void
    {
        $this->grnIds = [];
        $this->received = [];
        $this->amount = '';
        $this->resetValidation();
    }

    public function updatedGrnIds(): void
    {
        $open = app(PayablesService::class)->openGrnRows($this->supplierId)->keyBy('id');
        $next = [];
        foreach (array_filter($this->grnIds) as $id) {
            $key = (string) (int) $id;
            $row = $open->get((int) $key);
            $next[$key] = array_key_exists($key, $this->received)
                ? (string) $this->received[$key]
                : ($row ? (string) $row['open'] : '');
        }
        $this->received = $next;
        $this->syncTotal();
    }

    public function updatedReceived(): void
    {
        $this->syncTotal();
    }

    public function save(PayablesService $payables): void
    {
        $this->validate([
            'supplierId' => ['required', 'exists:suppliers,id'],
            'grnIds' => ['required', 'array', 'min:1'],
            'mode' => ['required', Rule::in(array_map(fn (PaymentMode $mode) => $mode->value, PaymentMode::cases()))],
            'paidOn' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);

        $rows = $payables->openGrnRows($this->supplierId)->keyBy('id');
        $ids = array_values(array_filter(array_map('intval', $this->grnIds)));
        $lines = [];
        foreach ($ids as $id) {
            $row = $rows->get($id);
            if (! $row) {
                $this->addError('grnIds', 'Choose an open GRN.');

                return;
            }
            $line = round((float) ($this->received[(string) $id] ?? 0), 2);
            if ($line <= 0) {
                $this->addError('received.'.$id, 'Enter how much is paid on '.$row['number'].'.');

                return;
            }
            if ($line - $row['open'] > 0.009) {
                $this->addError('received.'.$id, 'That is above the open balance on '.$row['number'].'.');

                return;
            }
            $lines[] = ['grn_id' => $id, 'amount' => $line];
        }

        $amount = round(array_sum(array_column($lines, 'amount')), 2);

        DB::transaction(function () use ($amount, $lines) {
            $payment = SupplierPayment::create([
                'supplier_id' => $this->supplierId,
                'kind' => 'grn',
                'payment_date' => $this->paidOn,
                'amount' => $amount,
                'mode' => $this->mode,
                'reference' => $this->reference ?: null,
                'recorded_by_id' => auth()->id(),
            ]);
            foreach ($lines as $line) {
                SupplierPaymentLine::create([
                    'supplier_payment_id' => $payment->id,
                    'grn_id' => $line['grn_id'],
                    'amount' => $line['amount'],
                ]);
            }
        });

        session()->flash('flash', count($lines) > 1 ? 'Clubbed GRN payment recorded.' : 'GRN payment recorded.');

        $this->redirect(route('accounts.payables'), navigate: true);
    }

    public function render(PayablesService $payables)
    {
        $grns = $this->supplierId ? $payables->openGrnRows($this->supplierId) : collect();
        $ids = array_values(array_filter(array_map('intval', $this->grnIds)));

        return view('livewire.accounts.pay-grn-page', [
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'grns' => $grns,
            'selected' => $grns->whereIn('id', $ids)->values(),
            'modes' => PaymentMode::cases(),
            'selectedCount' => count($ids),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Pay against GRNs']);
    }

    private function syncTotal(): void
    {
        $sum = 0.0;
        foreach ($this->received as $value) {
            if (is_numeric($value)) {
                $sum += (float) $value;
            }
        }
        $this->amount = $sum > 0 ? (string) round($sum, 2) : '';
    }
}
