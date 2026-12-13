<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\User;
use App\Policies\InvoicePolicy;
use App\Policies\JobOrderPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(JobOrder::class, JobOrderPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);

        Gate::define('manage-system', fn (User $u) => $u->hasRole(UserRole::Admin));
        Gate::define('view-settings', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager));
        Gate::define('view-audit-logs', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager));
        Gate::define('manage-employees', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager));
        Gate::define('manage-customers', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager, UserRole::ServiceAdvisor));
        Gate::define('manage-suppliers', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager, UserRole::InventoryStaff));
        Gate::define('manage-catalog', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager));
        Gate::define('manage-appointments', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager, UserRole::ServiceAdvisor));
        Gate::define('manage-quotations', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager, UserRole::ServiceAdvisor));
        Gate::define('manage-inventory', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager, UserRole::InventoryStaff));
        Gate::define('approve-stock-adjustments', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager));
        Gate::define('manage-invoices', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager, UserRole::Cashier));
        Gate::define('approve-payment-adjustments', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager));
        Gate::define('credit-override', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager));
        Gate::define('view-financial-reports', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager, UserRole::Cashier));
        Gate::define('manage-expenses', fn (User $u) => $u->hasRole(UserRole::Admin, UserRole::Manager, UserRole::Cashier));
    }
}
