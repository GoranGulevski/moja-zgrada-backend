<?php

namespace App\Filament\Resources\NotificationResource\Widgets;

use App\Models\UserNotification;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UnreadNotificationsStats extends BaseWidget
{
    protected function getStats(): array
    {
        $total = UserNotification::count();
        $unread = UserNotification::whereNull('read_at')->count();

        return [
            Stat::make('Вкупно испратени', $total),
            Stat::make('Непрочитани', $unread)
                ->color('warning'),
        ];
    }
}
