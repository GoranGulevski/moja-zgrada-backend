<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PoolResource\Pages;
use App\Models\Pool;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PoolResource extends Resource
{
    protected static ?string $model = Pool::class;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Гласања и анкети';
    protected static ?string $label = 'Гласање';
    protected static ?string $pluralLabel = 'Гласања';
    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Основни информации')
                ->schema([
                    Forms\Components\Select::make('building_id')
                        ->label('Зграда')
                        ->relationship('building', 'name')
                        ->searchable()
                        ->required()
                        ->preload(),

                    Forms\Components\TextInput::make('title')
                        ->label('Наслов')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Textarea::make('description')
                        ->label('Опис')
                        ->rows(4)
                        ->nullable(),

                    Forms\Components\Select::make('status')
                        ->label('Статус')
                        ->options([
                            'open' => 'Отворено',
                            'closed' => 'Затворено',
                        ])
                        ->default('open')
                        ->required(),

                    Forms\Components\DatePicker::make('expires_at')
                        ->label('Истекува на')
                        ->helperText('Опционално: автоматски ќе се затвори на овој датум.')
                        ->nullable()
                        ->minDate(now()),
                ]),

            Forms\Components\Repeater::make('options')
                ->label('Опции за гласање')
                ->relationship('options')
                ->schema([
                    Forms\Components\TextInput::make('text')
                        ->label('Опција')
                        ->required()
                        ->maxLength(255),
                ])
                ->minItems(2)
                ->columns(1)
                ->reorderable()
                ->createItemButtonLabel('➕ Додај опција'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('Наслов')->sortable()->searchable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Статус')
                    ->colors(['success' => 'open', 'danger' => 'closed'])
                    ->formatStateUsing(fn($state) => $state === 'open' ? 'Отворено' : 'Затворено'),
                Tables\Columns\TextColumn::make('options_count')->counts('options')->label('Опции'),
                Tables\Columns\TextColumn::make('expires_at')->date('d.m.Y')->label('Истекува'),
                Tables\Columns\TextColumn::make('created_at')->dateTime('d.m.Y H:i')->label('Креирано'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPools::route('/'),
            'create' => Pages\CreatePool::route('/create'),
            'edit' => Pages\EditPool::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('options')
            ->with('user:id,name');
    }
}

