<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PushNotificationResource\Pages;
use App\Models\PushLog;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PushNotificationResource extends Resource
{
    protected static ?string $model = PushLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';
    protected static ?string $navigationLabel = 'Push Notifications';
    protected static ?string $navigationGroup = 'System';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                // ----------------------------------------------------
                // SECTION: TARGET GROUP
                // ----------------------------------------------------
                Forms\Components\Section::make('Target')
                    ->schema([
                        Forms\Components\Select::make('target_type')
                            ->label('Target Type')
                            ->options([
                                'residents'     => 'All Residents',
                                'admins'        => 'All Admins',
                                'all_users'     => 'All Users',
                                'building'      => 'By Building',
                                'user'          => 'Specific User',
                                'custom_users'  => 'Multiple Users',
                            ])
                            ->required()
                            ->reactive(),

                        // BUILDING
                        Forms\Components\Select::make('building_id')
                            ->label('Building')
                            ->relationship('building', 'name')
                            ->searchable()
                            ->visible(fn (Get $get) => $get('target_type') === 'building')
                            ->required(fn (Get $get) => $get('target_type') === 'building'),

                        // SINGLE USER
                        Forms\Components\Select::make('user_id')
                            ->label('User')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->visible(fn (Get $get) => $get('target_type') === 'user')
                            ->required(fn (Get $get) => $get('target_type') === 'user'),

                        // MULTIPLE USERS
                        Forms\Components\MultiSelect::make('user_ids')
                            ->label('Users')
                            ->options(fn () => User::query()
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->toArray())
                            ->searchable()
                            ->visible(fn (Get $get) => $get('target_type') === 'custom_users')
                            ->required(fn (Get $get) => $get('target_type') === 'custom_users'),
                    ])
                    ->columns(2),

                // ----------------------------------------------------
                // SECTION: MESSAGE
                // ----------------------------------------------------
                Forms\Components\Section::make('Message')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Title')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Textarea::make('body')
                            ->label('Body')
                            ->required()
                            ->rows(3),

                        Forms\Components\TextInput::make('route')
                            ->label('Deep-link route (optional)')
                            ->helperText('Example: "/issues/15", "/voting/3", "/payments/10"')
                            ->maxLength(255),

                        Forms\Components\KeyValue::make('data')
                            ->label('Additional Payload')
                            ->helperText('Optional FCM "data" fields.')
                            ->keyLabel('Key')
                            ->valueLabel('Value')
                            ->addButtonLabel('Add item'),
                    ])
                    ->columns(2),

                // ----------------------------------------------------
                // SECTION: PUSH PREVIEW
                // ----------------------------------------------------
                Forms\Components\Section::make('Preview')
                    ->schema([
                        Forms\Components\View::make('filament.push.preview')
                            ->label(false),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('title')
                    ->label('Title')
                    ->limit(40)
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('target_type')
                    ->label('Target')
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'residents'    => 'Residents',
                        'admins'       => 'Admins',
                        'all_users'    => 'All Users',
                        'building'     => 'Building',
                        'user'         => 'User',
                        'custom_users' => 'Multi Users',
                        default        => ucfirst($state),
                    }),

                Tables\Columns\TextColumn::make('sent_count')
                    ->label('Sent')
                    ->sortable(),

                Tables\Columns\TextColumn::make('failed_count')
                    ->label('Failed')
                    ->sortable(),

                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Created By')
                    ->default('-')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])

            ->filters([
                Tables\Filters\SelectFilter::make('target_type')
                    ->label('Target Type')
                    ->options([
                        'residents'    => 'Residents',
                        'admins'       => 'Admins',
                        'all_users'    => 'All Users',
                        'building'     => 'Building',
                        'user'         => 'User',
                        'custom_users' => 'Multi Users',
                    ]),
            ])

            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()->visible(false),
            ])

            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPushNotifications::route('/'),
            'create' => Pages\CreatePushNotification::route('/create'),
            'view'   => Pages\ViewPushNotification::route('/{record}'),
        ];
    }
}
