<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\NoteStatus;
use App\Enums\NoteType;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class Invoice extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'status' => InvoiceStatus::class,
            'invoice_date' => 'date',
            'due_date' => 'date',
            'total_taxable' => 'decimal:2',
            'cgst' => 'decimal:2',
            'sgst' => 'decimal:2',
            'igst' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        if (in_array($user->user_type, [
            UserType::ADMIN,
            UserType::SALES_HEAD,
            UserType::ACCOUNTS,
        ], true)) {
            return $query;
        }

        return $query->whereHas('customer', fn (Builder $customerQuery) => $customerQuery->where('owner_id', $user->id));
    }

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class, 'so_id');
    }

    public function dispatch()
    {
        return $this->belongsTo(Dispatch::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines()
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function allocations()
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function notes()
    {
        return $this->hasMany(CreditDebitNote::class);
    }

    public function paidAmount(): float
    {
        return round((float) $this->allocations()
            ->whereHas('receipt', fn ($q) => $q->where('status', PaymentReceiptStatus::CLEARED))
            ->sum('amount'), 2);
    }

    public function approvedNoteNet(): float
    {
        $notes = $this->relationLoaded('notes')
            ? $this->notes->where('status', NoteStatus::APPROVED->value)
            : $this->notes()->where('status', NoteStatus::APPROVED->value)->get();

        $net = 0.0;
        foreach ($notes as $note) {
            $total = (float) $note->amount + (float) $note->gst_amount;
            $net += $note->type === NoteType::CREDIT ? $total : -$total;
        }

        return round($net, 2);
    }

    public function getBalanceAttribute(): float
    {
        if ($this->status === InvoiceStatus::CANCELLED) {
            return 0.0;
        }

        return max(0, round((float) $this->grand_total - $this->paidAmount() - $this->approvedNoteNet(), 2));
    }

    public function getIsOverdueAttribute(): bool
    {
        if (in_array($this->status, [InvoiceStatus::PAID, InvoiceStatus::CANCELLED], true)) {
            return false;
        }

        if (! $this->due_date || $this->due_date->gte(now()->startOfDay())) {
            return false;
        }

        return $this->balance > 0.0001;
    }

    /**
     * Display status — OVERDUE when due and balance remains (even before nightly persist).
     */
    public function getDisplayStatusAttribute(): InvoiceStatus
    {
        if ($this->is_overdue && $this->status !== InvoiceStatus::CANCELLED) {
            return InvoiceStatus::OVERDUE;
        }

        return $this->status ?? InvoiceStatus::UNPAID;
    }

    public function paymentProgressPct(): float
    {
        $total = (float) $this->grand_total;
        if ($total <= 0) {
            return 100.0;
        }

        return min(100, round(($this->paidAmount() / $total) * 100, 1));
    }
}
