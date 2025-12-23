<?php

namespace App\Filament\Widgets;

use App\Models\ForumPost;
use Filament\Tables;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ForumTable extends BaseWidget
{
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => '1/2',
    ];

    protected function getTableQuery(): Builder|Relation|null
    {
        return ForumPost::query()->with('user')->latest()->limit(5);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('title')->label('Тема')->searchable(),
            Tables\Columns\TextColumn::make('user.name')->label('Автор'),
            Tables\Columns\TextColumn::make('created_at')->label('Креирана')->date(),
            Tables\Columns\IconColumn::make('is_active')
                ->label('Активна')
                ->boolean()
                ->trueIcon('heroicon-o-check-circle')
                ->falseIcon('heroicon-o-x-circle'),
        ];
    }

    protected function getTableHeading(): string
    {
        return '💬 Последни форум теми';
    }
}
