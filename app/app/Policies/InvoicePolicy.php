<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            UserRole::Admin,
            UserRole::Manager,
            UserRole::ServiceAdvisor,
            UserRole::Cashier,
        );
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager, UserRole::Cashier);
    }

    public function recordPayment(User $user, Invoice $invoice): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager, UserRole::Cashier);
    }

    public function adjustPayment(User $user, Invoice $invoice): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager);
    }

    public function voidInvoice(User $user, Invoice $invoice): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager);
    }
}
