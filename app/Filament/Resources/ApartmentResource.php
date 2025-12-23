<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ApartmentResource\Pages;
use App\Models\Apartment;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ApartmentResource extends Resource
{
    protected static ?string $model = Apartment::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Зграда';
    protected static ?string $navigationLabel = 'Станови';
    protected static ?string $modelLabel = 'Стан';
    protected static ?string $pluralModelLabel = 'Станови';
    protected static ?int $navigationSort = 2;

    // ────────────────────────────────
    // 🧱 ФОРМУЛАР ЗА КРЕИРАЊЕ / УРЕДУВАЊЕ СТАН
    // ────────────────────────────────
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([

                        Forms\Components\TextInput::make('number')
                            ->label('Број на стан')
                            ->maxLength(50)
                            ->required()
                            ->placeholder('Пример: A-12'),

                        Forms\Components\TextInput::make('floor')
                            ->label('Кат')
                            ->numeric()
                            ->required()
                            ->placeholder('Пример: 5'),

                        Forms\Components\TextInput::make('area')
                            ->label('Квадратура (m²)')
                            ->numeric()
                            ->step('0.1')
                            ->required()
                            ->default(0)
                            ->hint('Внесете површина во квадратни метри'),

                        Forms\Components\Select::make('users')
                            ->label('Станари / Сопственици')
                            ->multiple()
                            ->relationship('users', 'name')
                            ->searchable()
                            ->preload()
                            ->hint('Избери повеќе станари (максимум 2 по стан)'),

                        Forms\Components\TextInput::make('building')
                            ->label('Зграда')
                            ->default('Moja Zgrada 1')
                            ->disabled(),
                    ]),
            ]);
    }

    // ────────────────────────────────
    // 📋 ТАБЕЛА СО СИТЕ СТАНОВИ
    // ────────────────────────────────
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('number')
                    ->label('Број')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('floor')
                    ->label('Кат')
                    ->sortable(),

                Tables\Columns\TextColumn::make('area')
                    ->label('Квадратура')
                    ->suffix(' m²')
                    ->sortable(),

                Tables\Columns\TextColumn::make('users.name')
                    ->label('Станари / Сопственици')
                    ->badge()
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->searchable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Додаден')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    // ────────────────────────────────
    // 🔗 НАВИГАЦИЈА / РУТИ
    // ────────────────────────────────
    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListApartments::route('/'),
            'create' => Pages\CreateApartment::route('/create'),
            'edit'   => Pages\EditApartment::route('/{record}/edit'),
        ];
    }

    // ────────────────────────────────
    // ⚡ ОПТИМИЗИРАН QUERY
    // ────────────────────────────────
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->select(['id', 'number', 'area', 'created_at'])
            ->with(['users:id,name']);
    }
}
