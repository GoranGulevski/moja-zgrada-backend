<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Notification;

class NotificationPolicy
{
    public function view(User $user, Notification $notification): bool
    {
        return $notification->users()->where('user_id', $user->id)->exists();
    }

    public function markAsRead(User $user, Notification $notification): bool
    {
        return $notification->users()->where('user_id', $user->id)->exists();
    }

    public function create(User $user): bool
{
    return $user->role === 'admin'; // или каква и да е твојата admin логика
}
}
