<?php

namespace App\Policies;

use App\Models\Finance\Invoice;
use App\Models\User;
use App\Services\Finance\CompanyContext;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->isSuperAdmin() && $this->sameCompany($user, $invoice);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->isSuperAdmin()
            && $this->sameCompany($user, $invoice)
            && $invoice->isDraft();
    }

    public function issue(User $user, Invoice $invoice): bool
    {
        return $user->isSuperAdmin()
            && $this->sameCompany($user, $invoice)
            && $invoice->isDraft();
    }

    public function send(User $user, Invoice $invoice): bool
    {
        return $user->isSuperAdmin()
            && $this->sameCompany($user, $invoice)
            && ! $invoice->isDraft()
            && $invoice->status !== 'cancelled';
    }

    public function recordPayment(User $user, Invoice $invoice): bool
    {
        return $user->isSuperAdmin()
            && $this->sameCompany($user, $invoice)
            && ! $invoice->isDraft()
            && ! in_array($invoice->status, ['cancelled', 'paid'], true);
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $user->isSuperAdmin()
            && $this->sameCompany($user, $invoice)
            && ! $invoice->isDraft()
            && $invoice->status !== 'cancelled'
            && (float) $invoice->amount_paid <= 0;
    }

    public function creditNote(User $user, Invoice $invoice): bool
    {
        return $user->isSuperAdmin()
            && $this->sameCompany($user, $invoice)
            && ! $invoice->isDraft()
            && $invoice->status !== 'cancelled';
    }

    private function sameCompany(User $user, Invoice $invoice): bool
    {
        return CompanyContext::userCanAccess($user, (int) $invoice->company_id);
    }
}
