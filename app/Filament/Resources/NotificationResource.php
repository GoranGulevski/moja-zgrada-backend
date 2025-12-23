<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NotificationResource\Pages;
use App\Models\Notification;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class NotificationResource extends Resource
{
    protected static ?string $model = Notification::class;

    protected static ?string $navigationGroup = 'Систем';
    protected static ?string $navigationIcon = 'heroicon-o-bell';
    protected static ?string $navigationLabel = 'Известувања';
    protected static ?string $modelLabel = 'Известување';
    protected static ?string $pluralModelLabel = 'Известувања';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')
                ->label('Наслов')
                ->required()
                ->maxLength(255),

            Forms\Components\Textarea::make('body')
                ->label('Содржина')
                ->rows(6)
                ->required(),

            Forms\Components\Select::make('type')
                ->label('Тип')
                ->options([
                    'info' => 'Info',
                    'success' => 'Success',
                    'warning' => 'Warning',
                ])
                ->default('info'),

            // не е DB колона: го користиме за избор на приматели
            Forms\Components\Select::make('user_ids')
                ->label('Примаат корисници')
                ->multiple()
                ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                ->helperText('Остави празно за да пратиш до СИТЕ корисници.')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('title')->label('Наслов')->searchable(),
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('created_at')->label('Креирано')->dateTime(),
            ])
            ->defaultSort('created_at', 'desc');
            // Акциите (Edit/Delete/Send now) ги ставаме во страниците подолу
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListNotifications::route('/'),
            'create' => Pages\CreateNotification::route('/create'),
            'edit'   => Pages\EditNotification::route('/{record}/edit'),
        ];
    }
}
