<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\Payment;
use App\Models\Issue;
use App\Models\ForumPost;
use App\Models\Voting;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('👥 Корисници', User::count())->color('info'),
            Stat::make('💰 Вкупен приход', number_format(Payment::sum('total_amount'), 2) . ' ден.')->color('success'),
            Stat::make('✅ Платени', number_format(Payment::where('status', 'paid')->sum('total_amount'), 2) . ' ден.')->color('success'),
            Stat::make('❌ Неплатени', number_format(Payment::where('status', 'unpaid')->sum('total_amount'), 2) . ' ден.')->color('danger'),
            Stat::make('💬 Форум теми', ForumPost::count())->color('primary'),
        ];
    }
}
