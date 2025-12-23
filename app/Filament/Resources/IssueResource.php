<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IssueResource\Pages;
use App\Models\Issue;
use App\Models\Apartment;
use App\Services\IssueStatusService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

class IssueResource extends Resource
{
    protected static ?string $model = Issue::class;
    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';
    protected static ?string $navigationGroup = 'Operations';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Основно')->schema([
                TextInput::make('title')->label('Title')->required()->maxLength(255),
                Textarea::make('description')->label('Description')->rows(5),
                Select::make('status')->label('Status')->required()->options([
                    'open' => 'open',
                    'in-progress' => 'in-progress',
                    'resolved' => 'resolved',
                    'closed' => 'closed',
                ])->default('open'),
                Select::make('priority')->label('Priority')->options([
                    'low' => 'low',
                    'medium' => 'medium',
                    'high' => 'high',
                ])->default('medium'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('title')->searchable()->limit(50),
                Tables\Columns\BadgeColumn::make('status')->colors([
                    'secondary' => 'open',
                    'warning'   => 'in-progress',
                    'success'   => 'resolved',
                    'danger'    => 'closed',
                ]),
                Tables\Columns\TextColumn::make('user.name')->label('Author'),
                Tables\Columns\TextColumn::make('comments_count')->counts('comments')->label('Comments'),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'open' => 'open',
                    'in-progress' => 'in-progress',
                    'resolved' => 'resolved',
                    'closed' => 'closed',
                ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),

                // 🟦 NEW: In Progress
                Tables\Actions\Action::make('inProgress')
                    ->label('Mark as In Progress')
                    ->visible(fn($record) => $record->status === 'open')
                    ->action(function ($record) {
                        if (!IssueStatusService::changeStatus($record, 'in-progress')) {
                            Notification::make()->danger()->title('Недозволена транзиција')->send();
                            return;
                        }
                        Notification::make()->success()->title('Статусот е ажуриран.')->send();
                    }),

                // 🟩 NEW: Resolve
                Tables\Actions\Action::make('resolve')
                    ->label('Resolve Issue')
                    ->visible(fn($record) => in_array($record->status, ['in-progress']))
                    ->action(function ($record) {
                        if (!IssueStatusService::changeStatus($record, 'resolved')) {
                            Notification::make()->danger()->title('Недозволена транзиција')->send();
                            return;
                        }
                        Notification::make()->success()->title('Проблемот е означен како решен.')->send();
                    }),

                // 🟥 NEW: Close
                Tables\Actions\Action::make('close')
                    ->label('Close')
                    ->visible(fn($record) => in_array($record->status, ['open','in-progress']))
                    ->action(function ($record) {
                        if (!IssueStatusService::changeStatus($record, 'closed')) {
                            Notification::make()->danger()->title('Недозволена транзиција')->send();
                            return;
                        }
                        Notification::make()->success()->title('Проблемот е затворен.')->send();
                    }),

                // 🔵 NEW: Reopen
                Tables\Actions\Action::make('reopen')
                    ->label('Reopen')
                    ->visible(fn($record) => in_array($record->status, ['resolved','closed']))
                    ->action(function ($record) {
                        if (!IssueStatusService::changeStatus($record, 'open')) {
                            Notification::make()->danger()->title('Недозволена транзиција')->send();
                            return;
                        }
                        Notification::make()->success()->title('Проблемот е повторно отворен.')->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $user = auth()->user();
        if ($user && $user->apartment_id) {
            $buildingId = Apartment::where('id', $user->apartment_id)->value('building_id');
            if ($buildingId) {
                $query->where('building_id', $buildingId);
            }
        }

        return $query->withCount(['comments']);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListIssues::route('/'),
            'create' => Pages\CreateIssue::route('/create'),
            'edit'   => Pages\EditIssue::route('/{record}/edit'),
            'view'   => Pages\ViewIssue::route('/{record}'),
        ];
    }
}
