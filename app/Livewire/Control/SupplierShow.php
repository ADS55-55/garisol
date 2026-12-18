<?php

namespace App\Livewire\Control;

use App\Models\AuditLog;
use App\Models\Grn;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Supplier')]
class SupplierShow extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'CONTROL';

    public Supplier $supplier;

    #[Url(except: 'overview')]
    public string $tab = 'overview';

    public string $paymentDate = '';

    public string $paymentAmount = '';

    public string $paymentReference = '';

    public string $paymentNote = '';

    public string $flash = '';

    public function mount(Supplier $supplier): void
    {
        $this->authorize('viewAny', Supplier::class);
        $this->supplier = $supplier->load(['paymentTerm', 'documents']);
        $this->paymentDate = now()->toDateString();
        if (! in_array($this->tab, $this->tabs(), true)) {
            $this->tab = 'overview';
        }
    }

    public function recordPayment(): void
    {
        $this->authorize('viewAny', Supplier::class);

        $validated = Validator::make([
            'paymentDate' => $this->paymentDate,
            'paymentAmount' => $this->paymentAmount,
            'paymentReference' => $this->paymentReference,
            'paymentNote' => $this->paymentNote,
        ], [
            'paymentDate' => ['required', 'date'],
            'paymentAmount' => ['required', 'numeric', 'gt:0'],
            'paymentReference' => ['nullable', 'string', 'max:80'],
            'paymentNote' => ['nullable', 'string', 'max:190'],
        ], [
            'paymentAmount.required' => 'Enter the amount paid.',
            'paymentAmount.gt' => 'The amount paid has to be more than zero.',
        ])->validate();

        SupplierPayment::create([
            'supplier_id' => $this->supplier->id,
            'payment_date' => $validated['paymentDate'],
            'amount' => $validated['paymentAmount'],
            'reference' => $validated['paymentReference'] ?: null,
            'note' => $validated['paymentNote'] ?: null,
            'recorded_by_id' => auth()->id(),
        ]);

        $this->paymentAmount = '';
        $this->paymentReference = '';
        $this->paymentNote = '';
        $this->paymentDate = now()->toDateString();
        $this->tab = 'ledger';
        $this->flash = 'Payment recorded on the supplier ledger.';
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, $this->tabs(), true) ? $tab : 'overview';
    }

    public function render()
    {
        $grns = Grn::query()
            ->with(['lines.product', 'enteredBy'])
            ->where('supplier_id', $this->supplier->id)
            ->latest('id')
            ->get();

        $received = 0.0;
        $rejectedQty = 0.0;
        $acceptedQty = 0.0;
        $prices = [];

        foreach ($grns as $grn) {
            foreach ($grn->lines as $line) {
                $received += (float) $line->qty_accepted * (float) $line->rate;
                $acceptedQty += (float) $line->qty_accepted;
                $rejectedQty += (float) $line->qty_rejected;
                $productId = $line->product_id;
                if (! isset($prices[$productId])) {
                    $prices[$productId] = [
                        'code' => $line->product?->item_code,
                        'name' => $line->product?->name ?? 'Material',
                        'qty' => 0.0,
                        'rate' => (float) $line->rate,
                        'when' => $grn->created_at,
                    ];
                }
                $prices[$productId]['qty'] += (float) $line->qty_accepted;
                if ($grn->created_at && (! $prices[$productId]['when'] || $grn->created_at->gt($prices[$productId]['when']))) {
                    $prices[$productId]['rate'] = (float) $line->rate;
                    $prices[$productId]['when'] = $grn->created_at;
                }
            }
        }

        $start = now()->startOfMonth()->subMonths(5);
        $labels = [];
        $inward = [];
        $rejected = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $start->copy()->addMonths($i);
            $labels[] = $month->format('M');
            $monthValue = 0.0;
            $monthRejected = 0.0;
            foreach ($grns as $grn) {
                if (! $grn->created_at || ! $grn->created_at->isSameMonth($month)) {
                    continue;
                }
                foreach ($grn->lines as $line) {
                    $monthValue += (float) $line->qty_accepted * (float) $line->rate;
                    $monthRejected += (float) $line->qty_rejected;
                }
            }
            $inward[] = round($monthValue, 2);
            $rejected[] = round($monthRejected, 3);
        }

        $payments = SupplierPayment::query()
            ->where('supplier_id', $this->supplier->id)
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        $entries = collect();
        foreach ($grns as $grn) {
            $value = round($grn->lines->sum(fn ($line) => (float) $line->qty_accepted * (float) $line->rate), 2);
            if ($value <= 0) {
                continue;
            }
            $entries->push([
                'date' => $grn->supplier_invoice_date?->toDateString() ?? $grn->created_at?->toDateString(),
                'sort' => ($grn->created_at?->timestamp ?? 0) * 10 + 1,
                'type' => 'INVOICE',
                'ref' => trim(($grn->supplier_invoice_no ?: $grn->grn_number).' · '.$grn->grn_number),
                'debit' => 0.0,
                'credit' => $value,
            ]);
        }
        foreach ($payments as $payment) {
            $entries->push([
                'date' => $payment->payment_date?->toDateString(),
                'sort' => ($payment->payment_date?->timestamp ?? 0) * 10 + 2,
                'type' => 'PAYMENT',
                'ref' => $payment->reference ?: 'Payment',
                'debit' => (float) $payment->amount,
                'credit' => 0.0,
            ]);
        }

        $running = 0.0;
        $ledger = [];
        foreach ($entries->sortBy(['date', 'sort'])->values() as $row) {
            $running = round($running + $row['credit'] - $row['debit'], 2);
            $ledger[] = $row + ['balance' => $running];
        }

        $invoices = $grns
            ->filter(fn (Grn $grn) => filled($grn->supplier_invoice_no))
            ->values();

        $audits = AuditLog::query()
            ->with('user')
            ->where('entity_type', $this->supplier->getMorphClass())
            ->where('entity_id', $this->supplier->id)
            ->latest('id')
            ->limit(40)
            ->get();

        return view('livewire.control.supplier-show', [
            'grns' => $grns,
            'prices' => collect($prices)->sortBy('name')->values(),
            'invoices' => $invoices,
            'audits' => $audits,
            'ledger' => $ledger,
            'received' => $received,
            'acceptedQty' => $acceptedQty,
            'rejectedQty' => $rejectedQty,
            'labels' => $labels,
            'inward' => $inward,
            'rejectedSeries' => $rejected,
            'lastInward' => $grns->first()?->created_at,
            'tabs' => [
                'overview' => 'Overview',
                'profile' => 'Profile',
                'commercial' => 'Commercial',
                'prices' => 'Price List',
                'inwards' => 'Inwards',
                'invoices' => 'Invoices',
                'ledger' => 'Ledger',
                'documents' => 'Documents',
                'audit' => 'Audit',
            ],
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->supplier->name,
        ]);
    }

    /**
     * @return list<string>
     */
    private function tabs(): array
    {
        return ['overview', 'profile', 'commercial', 'prices', 'inwards', 'invoices', 'ledger', 'documents', 'audit'];
    }
}
