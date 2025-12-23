<?php

namespace App\Filament\Resources;

use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder; // ✅ за query оптимизација

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'Зграда';
    protected static ?string $navigationLabel = 'Корисници';
    protected static ?string $modelLabel = 'Корисник';
    protected static ?string $pluralModelLabel = 'Корисници';
    protected static ?int $navigationSort = 2;

    // ────────────────────────────────
    // 🧾 ФОРМУЛАР (Create / Edit)
    // ────────────────────────────────
    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Име и презиме')
                ->required()
                ->maxLength(255),

            Forms\Components\TextInput::make('email')
                ->label('Е-маил адреса')
                ->email()
                ->required()
                ->unique(ignoreRecord: true),

            Forms\Components\TextInput::make('password')
                ->label('Лозинка')
                ->password()
                ->revealable()
                ->dehydrateStateUsing(fn($state) => filled($state) ? bcrypt($state) : null)
                ->dehydrated(fn($state) => filled($state))
                ->required(fn(string $operation): bool => $operation === 'create'),

            Forms\Components\Select::make('roles')
                ->label('Улога')
                ->relationship('roles', 'name')
                ->preload()
                ->searchable()
                ->required(),
        ]);
    }

    // ────────────────────────────────
    // 📋 ТАБЕЛА СО КОРИСНИЦИ
    // ────────────────────────────────
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Име и презиме')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Е-маил')
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('roles.name')
                    ->label('Улога')
                    ->colors([
                        'success' => fn($state) => strtolower($state) === 'admin',
                        'warning' => fn($state) => strtolower($state) === 'manager',
                        'gray'    => fn($state) => strtolower($state) === 'resident',
                    ])
                    ->formatStateUsing(fn($state) => match (strtolower($state)) {
                        'admin'    => 'Администратор',
                        'manager'  => 'Менаџер',
                        'resident' => 'Станар',
                        default    => ucfirst($state),
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Креиран на')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('roles')
                    ->label('Филтер по улога')
                    ->relationship('roles', 'name')
                    ->multiple(false),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Уреди'),
                Tables\Actions\DeleteAction::make()->label('Избриши'),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()->label('Избриши избрани'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    // ────────────────────────────────
    // 📄 Страници
    // ────────────────────────────────
    public static function getPages(): array
    {
        return [
            'index'  => \App\Filament\Resources\UserResource\Pages\ListUsers::route('/'),
            'create' => \App\Filament\Resources\UserResource\Pages\CreateUser::route('/create'),
            'edit'   => \App\Filament\Resources\UserResource\Pages\EditUser::route('/{record}/edit'),
        ];
    }

    // ────────────────────────────────
    // ⚡ ОПТИМИЗИРАН QUERY
    // ────────────────────────────────
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->select(['id', 'name', 'email', 'created_at'])
            ->with(['roles:id,name']); // само нужни полиња од roles
    }
}
