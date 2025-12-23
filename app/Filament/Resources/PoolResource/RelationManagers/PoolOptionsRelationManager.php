<?php

namespace App\Filament\Resources\PoolResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use Filament\Resources\RelationManagers\RelationManager;

class PoolOptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'options';
    protected static ?string $title = 'Опции за гласање';

    public function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('option_text')
                ->label('Опција')
                ->required()
                ->maxLength(255),
        ]);
    }

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('option_text')
                    ->label('Опција')
                    ->searchable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Додај опција'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Уреди'),
                Tables\Actions\DeleteAction::make()->label('Избриши'),
            ]);
    }
}
