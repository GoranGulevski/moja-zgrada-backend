<?php

namespace App\Filament\Widgets;

use App\Models\Issue;
use Filament\Tables;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class IssuesTable extends BaseWidget
{
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => '1/2',
    ];

    protected function getTableQuery(): Builder|Relation|null
    {
        return Issue::query()->latest()->limit(5);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('title')->label('Наслов')->searchable(),
            Tables\Columns\TextColumn::make('user.name')->label('Пријавил')->sortable(),
            Tables\Columns\TextColumn::make('priority')->label('Приоритет')->badge()
                ->colors([
                    'danger' => 'high',
                    'warning' => 'medium',
                    'info' => 'low',
                ]),
            Tables\Columns\BadgeColumn::make('status')->label('Статус')
                ->colors([
                    'danger' => 'open',
                    'warning' => 'in-progress',
                    'success' => 'resolved',
                ]),
        ];
    }

    protected function getTableHeading(): string
    {
        return '🧩 Последни пријавени проблеми';
    }
}
