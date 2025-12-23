<?php

namespace App\Filament\Widgets;

use App\Models\Pool;
use Filament\Tables;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class VotingTable extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected function getTableQuery(): Builder|Relation|null
    {
        return Pool::query()->latest()->limit(5);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('title')
                ->label('Гласање')
                ->sortable()
                ->searchable(),

            Tables\Columns\BadgeColumn::make('status')
                ->label('Статус')
                ->colors([
                    'success' => fn($state) => $state === 'active',
                    'warning' => fn($state) => $state === 'pending',
                    'danger'  => fn($state) => $state === 'closed',
                ])
                ->formatStateUsing(fn($state) => match ($state) {
                    'active' => 'Активно',
                    'pending' => 'Во најава',
                    'closed' => 'Затворено',
                    default => ucfirst($state),
                }),

            Tables\Columns\TextColumn::make('created_at')
                ->label('Креирано')
                ->dateTime('d.m.Y H:i')
                ->sortable(),
        ];
    }

    protected function getTableHeading(): string
    {
        return '🗳️ Последни гласања';
    }
}
