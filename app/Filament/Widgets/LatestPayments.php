<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use Filament\Tables;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class LatestPayments extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected function getTableQuery(): Builder|Relation|null
    {
        return Payment::query()->with(['user', 'apartment'])->latest()->limit(5);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('user.name')
                ->label('Корисник')
                ->sortable()
                ->searchable(),

            Tables\Columns\TextColumn::make('apartment.number')
                ->label('Стан')
                ->sortable(),

            Tables\Columns\TextColumn::make('month')
                ->label('Месец')
                ->sortable(),

            Tables\Columns\TextColumn::make('total_amount')
                ->label('Износ (ден.)')
                ->money('mkd', true)
                ->sortable(),

            Tables\Columns\BadgeColumn::make('status')
                ->label('Статус')
                ->colors([
                    'success' => fn($state) => $state === 'paid',
                    'danger' => fn($state) => $state === 'unpaid',
                ])
                ->formatStateUsing(fn($state) => match ($state) {
                    'paid' => 'Платено',
                    'unpaid' => 'Неплатено',
                    default => ucfirst($state),
                }),

            Tables\Columns\TextColumn::make('issued_at')
                ->label('Издадено')
                ->dateTime('d.m.Y H:i')
                ->sortable(),
        ];
    }

    protected function getTableHeading(): string
    {
        return '💳 Последни плаќања';
    }
}
