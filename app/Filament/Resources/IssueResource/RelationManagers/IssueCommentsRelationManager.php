<?php

namespace App\Filament\Resources\IssueResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class IssueCommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';
    protected static ?string $title = 'Коментари';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Textarea::make('body')
                ->label('Коментар')
                ->rows(3)
                ->placeholder('Напиши коментар...')
                ->required()
                ->maxLength(1000),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Корисник')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('body')
                    ->label('Коментар')
                    ->limit(120)
                    ->wrap(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Креирано на')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('💬 Нов коментар')
                    ->icon('heroicon-o-chat-bubble-left')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['user_id'] = Auth::id();
                        return $data;
                    })
                    ->after(function () {
                        Notification::make()
                            ->title('✅ Коментарот е успешно додаден!')
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Нема коментари засега')
            ->emptyStateDescription('Кликни на „Нов коментар“ за да додадеш прв.');
    }
}
