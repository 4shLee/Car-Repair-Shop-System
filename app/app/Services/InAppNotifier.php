<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\StaffAlertNotification;
use Illuminate\Support\Facades\Notification;

class InAppNotifier
{
    /**
     * @param  list<UserRole>  $roles
     */
    public function notifyRoles(array $roles, string $title, string $message, string $category = 'info', ?string $url = null): void
    {
        $roleValues = array_map(fn (UserRole $r) => $r->value, $roles);

        $recipients = User::query()
            ->where('is_active', true)
            ->whereIn('role', $roleValues)
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new StaffAlertNotification($title, $message, $category, $url));
        }
    }

    public function notifyUser(User $user, string $title, string $message, string $category = 'info', ?string $url = null): void
    {
        if ($user->is_active) {
            $user->notify(new StaffAlertNotification($title, $message, $category, $url));
        }
    }
}
