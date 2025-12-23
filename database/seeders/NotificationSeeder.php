<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();
        $n1 = Notification::create([
            'title' => 'Добредојдовте во Моја Зграда',
            'body' => 'Ова е ваша прва нотификација.',
            'type' => 'info',
            'status' => 'sent',
            'created_by' => $admin?->id,
        ]);

        foreach (User::all() as $user) {
            UserNotification::create([
                'user_id' => $user->id,
                'notification_id' => $n1->id,
                'delivered_at' => now(),
            ]);
        }
    }
}
