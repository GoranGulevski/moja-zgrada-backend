<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use App\Models\Apartment;
use Filament\Forms;
use Filament\Tables;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Forms\Form;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;
    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationGroup = 'Финансии';
    protected static ?string $navigationLabel = 'Плаќања';
    protected static ?int $navigationSort = 3;

    // ────────────────────────────────
    // 🧾 ФОРМУЛАР ЗА КРЕИРАЊЕ / УРЕДУВАЊЕ
    // ────────────────────────────────
    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('user_id')
                ->label('Станар')
                ->relationship('user', 'name')
                ->searchable()
                ->required()
                ->reactive()
                ->afterStateUpdated(fn (callable $set) => $set('apartment_id', null)),

            Forms\Components\Select::make('apartment_id')
                ->label('Стан')
                ->relationship('apartment', 'number')
                ->searchable()
                ->required()
                ->reactive()
                ->afterStateUpdated(function ($state, callable $set, callable $get) {
                    if (!$state) return;
                    $apartment = Apartment::find($state);
                    if ($apartment) {
                        $base = $get('base_amount') ?? 1000;
                        $pricePerM2 = $get('price_per_m2') ?? 10;
                        $total = $base + ($apartment->area * $pricePerM2);
                        $set('total_amount', $total);
                    }
                }),

            Forms\Components\TextInput::make('month')
                ->label('Месец')
                ->default(now()->translatedFormat('F Y'))
                ->required(),

            Forms\Components\DatePicker::make('issued_at')
                ->label('Датум на издавање')
                ->default(now())
                ->required(),

            Forms\Components\TextInput::make('base_amount')
                ->label('Основна такса')
                ->numeric()
                ->default(1000)
                ->reactive()
                ->afterStateUpdated(function ($state, callable $set, callable $get) {
                    $apartment = Apartment::find($get('apartment_id'));
                    if ($apartment) {
                        $total = $state + ($apartment->area * ($get('price_per_m2') ?? 10));
                        $set('total_amount', $total);
                    }
                }),

            Forms\Components\TextInput::make('price_per_m2')
                ->label('Цена по m²')
                ->numeric()
                ->default(10)
                ->reactive()
                ->afterStateUpdated(function ($state, callable $set, callable $get) {
                    $apartment = Apartment::find($get('apartment_id'));
                    if ($apartment) {
                        $total = ($get('base_amount') ?? 1000) + ($apartment->area * $state);
                        $set('total_amount', $total);
                    }
                }),

            Forms\Components\TextInput::make('total_amount')
                ->label('Вкупен износ (денари)')
                ->numeric()
                ->readOnly()
                ->required(),

            Forms\Components\Select::make('status')
                ->label('Статус')
                ->options([
                    'unpaid'  => 'Неплатено',
                    'pending' => 'Во тек',
                    'paid'    => 'Платено',
                ])
                ->default('unpaid')
                ->required(),

            Forms\Components\Textarea::make('description')
                ->label('Опис')
                ->rows(2)
                ->placeholder('Пример: Фактура за месец Октомври 2025 врз основа на квадратура.'),
        ]);
    }

    // ────────────────────────────────
    // 📋 ТАБЕЛА СО ПЛАЌАЊА
    // ────────────────────────────────
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),

                TextColumn::make('user.name')
                    ->label('Станар')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('apartment.number')
                    ->label('Стан')
                    ->sortable(),

                TextColumn::make('month')
                    ->label('Месец')
                    ->sortable(),

                TextColumn::make('total_amount')
                    ->label('Вкупно (денари)')
                    ->numeric()
                    ->sortable()
                    ->suffix(' ден.'),

                BadgeColumn::make('status')
                    ->label('Статус')
                    ->colors([
                        'success' => fn ($state): bool => strtolower((string) $state) === 'paid',
                        'warning' => fn ($state): bool => strtolower((string) $state) === 'pending',
                        'danger'  => fn ($state): bool => strtolower((string) $state) === 'unpaid',
                    ])
                    ->icons([
                        'heroicon-o-check-circle' => fn ($state): bool => strtolower((string) $state) === 'paid',
                        'heroicon-o-clock'        => fn ($state): bool => strtolower((string) $state) === 'pending',
                        'heroicon-o-x-circle'     => fn ($state): bool => strtolower((string) $state) === 'unpaid',
                    ])
                    ->formatStateUsing(fn ($state): string => match (strtolower((string) $state)) {
                        'paid'    => 'Платено',
                        'pending' => 'Во тек',
                        'unpaid'  => 'Неплатено',
                        default   => ucfirst((string) $state),
                    })
                    ->extraAttributes(['class' => 'px-3 py-1 font-medium text-sm text-center']),

                TextColumn::make('issued_at')
                    ->label('Издадено на')
                    ->dateTime('d.m.Y')
                    ->sortable(),

                TextColumn::make('paid_at')
                    ->label('Платено на')
                    ->dateTime('d.m.Y')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Креирано')
                    ->dateTime('d.m.Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])

            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Филтер по статус')
                    ->options([
                        'paid'    => 'Платено',
                        'pending' => 'Во тек',
                        'unpaid'  => 'Неплатено',
                    ]),
            ])

            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])

            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])

            // ✅ Пагинација ограничена (без "View All")
            ->paginationPageOptions([25, 50, 100]);
    }

    // ────────────────────────────────
    // 🔗 РЕЛАЦИИ
    // ────────────────────────────────
    public static function getRelations(): array
    {
        return [];
    }

    // ────────────────────────────────
    // 📄 PAGES
    // ────────────────────────────────
    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPayments::route('/'),
            'create' => Pages\CreatePayment::route('/create'),
            'edit'   => Pages\EditPayment::route('/{record}/edit'),
        ];
    }

    // ────────────────────────────────
    // ⚡ ОПТИМИЗИРАН QUERY
    // ────────────────────────────────
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['user:id,name', 'apartment:id,number,area'])
            ->select([
                'id',
                'user_id',
                'apartment_id',
                'month',
                'total_amount',
                'status',
                'issued_at',
                'paid_at',
                'created_at',
            ]);
    }

    // ────────────────────────────────
    // 🧠 AUTO-CACHE INVALIDATION
    // ────────────────────────────────
    public static function afterCreate($record): void
    {
        if ($record->user_id) {
            Cache::forget("dashboard_user_{$record->user_id}");
        }
    }

    public static function afterSave($record): void
    {
        if ($record->user_id) {
            Cache::forget("dashboard_user_{$record->user_id}");
        }
    }

    public static function afterDelete($record): void
    {
        if ($record->user_id) {
            Cache::forget("dashboard_user_{$record->user_id}");
        }
    }
}
