<?php

namespace App\Policies;

use App\Enums\UserType;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.view') && $this->ownsOrPrivileged($user, $invoice);
    }

    public function create(User $user): bool
    {
        return $user->can('invoices.create');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        // Invoices are never edited — cancellation is via credit note (Prompt 10).
        return false;
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        // Soft-delete / hard delete never allowed on invoices.
        return false;
    }

    private function ownsOrPrivileged(User $user, Invoice $invoice): bool
    {
        if (in_array($user->user_type, [UserType::SALES_HEAD, UserType::ACCOUNTS], true)) {
            return true;
        }

        return (int) optional($invoice->customer)->owner_id === (int) $user->id;
    }
}
