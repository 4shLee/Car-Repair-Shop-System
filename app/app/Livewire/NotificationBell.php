<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class NotificationBell extends Component
{
    public bool $open = false;

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function markAsRead(string $notificationId): void
    {
        $user = Auth::user();
        $notification = $user?->notifications()->where('id', $notificationId)->first();
        $notification?->markAsRead();
    }

    public function markAllRead(): void
    {
        Auth::user()?->unreadNotifications->markAsRead();
    }

    public function render(): View
    {
        $user = Auth::user();

        return view('livewire.notification-bell', [
            'unreadCount' => $user ? $user->unreadNotifications()->count() : 0,
            'notifications' => $user ? $user->notifications()->latest()->limit(8)->get() : collect(),
        ]);
    }
}
