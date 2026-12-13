<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\JobOrder;
use App\Models\User;

class JobOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(
            UserRole::Admin,
            UserRole::Manager,
            UserRole::ServiceAdvisor,
            UserRole::Mechanic,
            UserRole::Cashier,
            UserRole::InventoryStaff,
        );
    }

    public function view(User $user, JobOrder $jobOrder): bool
    {
        if ($user->hasRole(UserRole::Mechanic)) {
            return $jobOrder->isAssignedToUser($user);
        }

        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager, UserRole::ServiceAdvisor);
    }

    public function assignMechanic(User $user, JobOrder $jobOrder): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager, UserRole::ServiceAdvisor);
    }

    public function addRepairUpdate(User $user, JobOrder $jobOrder): bool
    {
        if ($user->hasRole(UserRole::Admin, UserRole::Manager)) {
            return true;
        }

        if ($user->hasRole(UserRole::Mechanic)) {
            return $jobOrder->isAssignedToUser($user);
        }

        return false;
    }

    public function transitionStatus(User $user, JobOrder $jobOrder): bool
    {
        if ($user->hasRole(UserRole::Admin, UserRole::Manager, UserRole::ServiceAdvisor)) {
            return true;
        }

        if ($user->hasRole(UserRole::Mechanic)) {
            return $jobOrder->isAssignedToUser($user);
        }

        return false;
    }

    public function performQa(User $user, JobOrder $jobOrder, bool $managerOverride = false): bool
    {
        if (! $user->hasRole(UserRole::Admin, UserRole::Manager, UserRole::ServiceAdvisor)) {
            return false;
        }

        if ($jobOrder->hasActivePerformingUser($user)) {
            return $managerOverride && $user->hasRole(UserRole::Admin, UserRole::Manager);
        }

        return true;
    }

    public function release(User $user, JobOrder $jobOrder): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager, UserRole::ServiceAdvisor);
    }

    public function cancel(User $user, JobOrder $jobOrder): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Manager, UserRole::ServiceAdvisor);
    }
}
