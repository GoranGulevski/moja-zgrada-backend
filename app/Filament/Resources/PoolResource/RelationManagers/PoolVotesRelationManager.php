<?php

namespace App\Filament\Resources\PoolResource\RelationManagers;

use Filament\Tables;
use Filament\Resources\RelationManagers\RelationManager;

class PoolVotesRelationManager extends RelationManager
{
    protected static string $relationship = 'votes';
    protected static ?string $title = 'Гласови';

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Корисник')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('option.option_text')
                    ->label('Гласал за')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Датум')
                    ->dateTime('d.m.Y H:i'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
