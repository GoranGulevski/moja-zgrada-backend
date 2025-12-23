<?php

namespace App\Filament\Resources\IssueResource\Pages;

use App\Filament\Resources\IssueResource;
use App\Models\IssueComment;
use App\Models\IssueMedia;
use Filament\Actions;
use Filament\Forms;
use Filament\Infolists;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use App\Services\IssueStatusService;

class ViewIssue extends ViewRecord
{
    protected static string $resource = IssueResource::class;

    // ─────────────────────────────────────────────
    // 🔹 HEADER ACTIONS (Edit / Delete / Change Status)
    // ─────────────────────────────────────────────
    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),

            Actions\Action::make('changeStatus')
                ->label('🛠 Промени статус')
                ->color('warning')
                ->icon('heroicon-m-arrow-path')
                ->form([
                    Forms\Components\Select::make('status')
                        ->label('Нов статус')
                        ->options([
                            'open'         => 'Open',
                            'in-progress'  => 'In Progress',
                            'resolved'     => 'Resolved',
                            'closed'       => 'Closed',
                        ])
                        ->default(fn () => $this->record->status)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $issue = $this->record;

                    $oldStatus = $issue->status;
                    $newStatus = $data['status'];

                    // Ако нема промена
                    if ($oldStatus === $newStatus) {
                        Notification::make()
                            ->success()
                            ->title('Нема промена во статусот.')
                            ->send();
                        return;
                    }

                    // ✔ Централизирана логика (со PUSH)
                    $ok = IssueStatusService::changeStatus($issue, $newStatus);

                    if (!$ok) {
                        Notification::make()
                            ->danger()
                            ->title('Недозволена транзиција')
                            ->body("Од '{$oldStatus}' не може да се оди во '{$newStatus}'.")
                            ->send();
                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Статусот е променет.')
                        ->body("Проблемот е ажуриран од '{$oldStatus}' во '{$newStatus}'.")
                        ->send();

                    $this->dispatch('$refresh');
                }),
        ];
    }

    // ─────────────────────────────────────────────
    // 🔹 VIEW PAGE CONTENT (Infolist)
    // ─────────────────────────────────────────────
    public function infolist(Infolists\Infolist $infolist): Infolists\Infolist
    {
        return $infolist->schema([

            // 🧾 ДЕТАЛИ ЗА ПРОБЛЕМ
            Infolists\Components\Section::make('Детали за проблемот')
                ->description('Основни информации за пријавениот проблем.')
                ->schema([
                    Infolists\Components\TextEntry::make('title')->label('Наслов'),
                    Infolists\Components\TextEntry::make('description')->label('Опис'),
                    Infolists\Components\TextEntry::make('status')
                        ->label('Статус')
                        ->badge()
                        ->color(fn (string $state) => match ($state) {
                            'open' => 'warning',
                            'in-progress' => 'info',
                            'resolved' => 'success',
                            'closed' => 'gray',
                            default => 'gray',
                        }),
                    Infolists\Components\TextEntry::make('user.name')->label('Пријавил'),
                    Infolists\Components\TextEntry::make('created_at')
                        ->label('Креирано на')
                        ->dateTime('d.m.Y H:i'),
                ])
                ->columns(2),

            // 🖼️ ПРИКАЧЕНИ СЛИКИ
            Infolists\Components\Section::make('Прикачени слики')
                ->description('Сите слики прикачени за овој проблем.')
                ->headerActions([
                    Infolists\Components\Actions\Action::make('addMedia')
                        ->label('📎 Прикачи слика')
                        ->color('success')
                        ->icon('heroicon-m-photo')
                        ->modalHeading('Прикачи нови слики')
                        ->modalSubmitActionLabel('Прикачи')
                        ->form([
                            Forms\Components\FileUpload::make('files')
                                ->label('Избери слики')
                                ->multiple()
                                ->required()
                                ->image()
                                ->directory('issues/media')
                                ->maxSize(4096),
                        ])
                        ->action(function (array $data): void {
                            foreach ($data['files'] as $path) {
                                IssueMedia::create([
                                    'issue_id'  => $this->record->id,
                                    'user_id'   => Auth::id(),
                                    'file_path' => $path,
                                ]);
                            }

                            Notification::make()
                                ->title('✅ Сликите се успешно прикачени!')
                                ->success()
                                ->send();

                            $this->dispatch('$refresh');
                        }),
                ])
                ->schema([
                    Infolists\Components\ImageEntry::make('media.file_url')
                        ->label('Слики')
                        ->hidden(fn ($record) => $record->media->isEmpty())
                        ->size(240),
                ]),

            // 💬 КОМЕНТАРИ
            Infolists\Components\Section::make('Коментари')
                ->description('Сите коментари за овој проблем.')
                ->headerActions([
                    Infolists\Components\Actions\Action::make('addComment')
                        ->label('💬 Додади коментар')
                        ->color('primary')
                        ->icon('heroicon-m-chat-bubble-left-right')
                        ->modalHeading('Нов коментар')
                        ->modalSubmitActionLabel('Објави')
                        ->form([
                            Forms\Components\Textarea::make('body')
                                ->label('Коментар')
                                ->rows(4)
                                ->required()
                                ->placeholder('Напиши коментар...'),
                        ])
                        ->action(function (array $data): void {
                            IssueComment::create([
                                'issue_id' => $this->record->id,
                                'user_id'  => Auth::id(),
                                'body'     => $data['body'],
                            ]);

                            Notification::make()
                                ->title('✅ Коментарот е успешно објавен!')
                                ->success()
                                ->send();

                            $this->dispatch('$refresh');
                        }),
                ])
                ->schema([
                    Infolists\Components\RepeatableEntry::make('comments')
                        ->label('')
                        ->schema([
                            Infolists\Components\TextEntry::make('user.name')
                                ->label('Корисник')
                                ->weight('bold'),
                            Infolists\Components\TextEntry::make('body')->label('Коментар'),
                            Infolists\Components\TextEntry::make('created_at')
                                ->label('Време')
                                ->dateTime('d.m.Y H:i')
                                ->color('gray'),
                        ])
                        ->visible(fn ($record) => $record->comments->isNotEmpty())
                        ->placeholder('Нема коментари засега.'),
                ])
                ->collapsible(),
        ]);
    }
}
