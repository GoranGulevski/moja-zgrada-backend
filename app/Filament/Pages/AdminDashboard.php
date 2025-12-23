<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class AdminDashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static ?string $navigationLabel = 'Почетна';
    protected static ?string $title = 'Админ Панел';
    protected static ?string $navigationGroup = 'Администрација';
    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.admin-dashboard';

    public function getWidgets(): array
    {
        return [
            \App\Filament\Widgets\StatsOverview::class,
            \App\Filament\Widgets\LatestPayments::class,
            \App\Filament\Widgets\IssuesTable::class,
            \App\Filament\Widgets\ForumTable::class,
        ];
    }
}
