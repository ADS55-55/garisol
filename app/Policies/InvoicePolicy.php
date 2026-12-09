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
        return $user->can('invoices.view') && $this->canSeeRecord($user, optional($invoice->customer)->owner_id);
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

    private function canSeeRecord(User $user, ?int $ownerId): bool
    {
        if (! in_array($user->user_type, [UserType::AGENT, UserType::IN_HOUSE_SALES], true)) {
            return true;
        }

        return $ownerId !== null && (int) $ownerId === (int) $user->id;
    }
}
