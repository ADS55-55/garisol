<?php

namespace App\Livewire\Accounts;

use App\Enums\NoteType;
use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;
use App\Models\PaymentReceipt;
use App\Services\NoteService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.garrisol')]
#[Title('Post-Dated Cheques')]
class ChequesPage extends Component
{
    use WithFileUploads;

    public string $workspace = 'ACCOUNTS';

    public string $month;

    public ?int $bounceId = null;

    public string $bounceDate = '';

    public string $bounceReason = 'Insufficient funds';

    public string $bounceCharges = '';

    public bool $chargeCustomer = true;

    public $memo = null;

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
        $this->month = now()->timezone('Asia/Kolkata')->format('Y-m');
        $this->bounceDate = now()->timezone('Asia/Kolkata')->toDateString();
    }

    public function shiftMonth(int $delta): void
    {
        $this->month = Carbon::parse($this->month.'-01')->addMonths($delta)->format('Y-m');
    }

    public function clear(int $id, PaymentService $payments): void
    {
        abort_unless(auth()->user()->can('accounts.edit'), 403);
        $receipt = PaymentReceipt::query()->findOrFail($id);
        try {
            $payments->clearPdc($receipt, auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }
        $this->flash = $receipt->receipt_number.' marked cleared.';
    }

    public function startBounce(int $id): void
    {
        abort_unless(auth()->user()->can('accounts.edit'), 403);
        $this->bounceId = $id;
        $this->memo = null;
        $this->bounceCharges = '';
        $this->chargeCustomer = true;
    }

    public function confirmBounce(PaymentService $payments, NoteService $notes): void
    {
        abort_unless(auth()->user()->can('accounts.edit'), 403);
        $receipt = PaymentReceipt::query()->with('allocations')->findOrFail($this->bounceId);
        $charges = round((float) $this->bounceCharges, 2);

        if ($this->chargeCustomer && $charges > 0 && ! $this->memo) {
            throw ValidationException::withMessages(['memo' => 'Upload the bank memo before charging the customer.']);
        }

        $invoiceId = $receipt->allocations->pluck('invoice_id')->filter()->first();
        $note = trim($this->bounceReason.' on '.$this->bounceDate.($charges > 0 ? ' · bank charges '.$charges : ''));

        try {
            $payments->bouncePdc($receipt, auth()->user(), $note);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }

        if ($this->chargeCustomer && $charges > 0 && $invoiceId && $this->memo) {
            $notes->submit([
                'invoice_id' => $invoiceId,
                'type' => NoteType::DEBIT->value,
                'amount' => $charges,
                'gst_amount' => 0,
                'reason' => 'Bounce charges · '.$receipt->receipt_number.' · '.$this->bounceReason,
            ], auth()->user(), [$this->memo]);
            $this->flash = 'Bounce recorded. A debit note for the bank charges is waiting on approval.';
        } else {
            $this->flash = 'Bounce recorded. Allocations are reversed and the salesperson has been told.';
        }

        $this->bounceId = null;
        $this->memo = null;
    }

    public function render()
    {
        $cursor = Carbon::parse($this->month.'-01')->timezone('Asia/Kolkata');
        $rows = PaymentReceipt::query()
            ->with('customer')
            ->where(function ($q) {
                $q->where('mode', PaymentMode::PDC)
                    ->orWhereIn('status', [PaymentReceiptStatus::PENDING_PDC, PaymentReceiptStatus::BOUNCED]);
            })
            ->orderBy('cheque_date')
            ->get();

        $held = $rows->where('status', PaymentReceiptStatus::PENDING_PDC);
        $soon = $held->filter(fn ($r) => $r->cheque_date && $r->cheque_date->between(now()->startOfDay(), now()->addDays(14)));
        $clearedMonth = $rows->filter(fn ($r) => $r->status === PaymentReceiptStatus::CLEARED && $r->cheque_date && $r->cheque_date->isSameMonth($cursor));
        $bouncedFy = $rows->filter(function ($r) {
            if ($r->status !== PaymentReceiptStatus::BOUNCED || ! $r->cheque_date) {
                return $r->status === PaymentReceiptStatus::BOUNCED;
            }
            $fyStart = $r->cheque_date->month >= 4
                ? $r->cheque_date->copy()->startOfYear()->month(4)->startOfMonth()
                : $r->cheque_date->copy()->subYear()->month(4)->startOfMonth();

            return $r->cheque_date->gte($fyStart);
        });

        return view('livewire.accounts.cheques-page', [
            'rows' => $rows,
            'cursor' => $cursor,
            'heldValue' => (float) $held->sum('amount'),
            'heldCount' => $held->count(),
            'soonValue' => (float) $soon->sum('amount'),
            'clearedValue' => (float) $clearedMonth->sum('amount'),
            'clearedCount' => $clearedMonth->count(),
            'bouncedCount' => $bouncedFy->count(),
            'canEdit' => auth()->user()->can('accounts.edit'),
            'bouncing' => $this->bounceId ? $rows->firstWhere('id', $this->bounceId) : null,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Post-Dated Cheques']);
    }
}
