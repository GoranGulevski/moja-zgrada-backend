<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ForumPostResource\Pages;
use App\Filament\Resources\ForumPostResource\RelationManagers\ForumCommentsRelationManager;
use App\Models\ForumPost;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class ForumPostResource extends Resource
{
    protected static ?string $model = ForumPost::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationGroup = 'Community';
    protected static ?string $navigationLabel = 'Forum Posts';

    /**
     * FORM (Create / Edit)
     * Clean UI → нема building_id, нема user_id
     */
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Title')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Textarea::make('content')
                    ->label('Content')
                    ->required()
                    ->rows(6),

                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options([
                        'open'   => 'Open',
                        'closed' => 'Closed',
                    ])
                    ->default('open'),
            ]);
    }

    /**
     * TABLE list
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->sortable()
                    ->label('ID'),

                TextColumn::make('title')
                    ->searchable()
                    ->label('Title'),

                TextColumn::make('user.name')
                    ->label('Author'),

                TextColumn::make('status')
                    ->badge()
                    ->label('Status')
                    ->colors([
                        'success' => 'open',
                        'danger'  => 'closed',
                    ]),

                TextColumn::make('comments_count')
                    ->counts('comments')
                    ->label('Comments'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->label('Created'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * RELATIONS
     */
    public static function getRelations(): array
    {
        return [
            ForumCommentsRelationManager::class,
        ];
    }

    /**
     * PAGES
     */
    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListForumPosts::route('/'),
            'create' => Pages\CreateForumPost::route('/create'),
            'edit'   => Pages\EditForumPost::route('/{record}/edit'),
        ];
    }
}
