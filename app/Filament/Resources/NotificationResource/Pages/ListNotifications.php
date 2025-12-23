<?php

namespace App\Filament\Resources\NotificationResource\Pages;

use App\Filament\Resources\NotificationResource;
use App\Models\Notification;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\DB;

class ListNotifications extends ListRecords
{
    protected static string $resource = NotificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // 👇 Ова го прикажува копчето „Create“ во листата
            Actions\CreateAction::make(),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            Actions\EditAction::make(),
            Action::make('sendNow')
                ->label('Прати сега')
                ->requiresConfirmation()
                ->action(function (Notification $record) {
                    // user_ids може да дојде од последната форма; ако нема – праќаме до сите
                    $userIds = request()->input('data.user_ids') ?? [];

                    if (empty($userIds)) {
                        $userIds = User::query()->pluck('id')->all();
                    } else {
                        $userIds = array_values(array_unique(array_map('intval', (array) $userIds)));
                    }

                    if (empty($userIds)) {
                        return;
                    }

                    $now = now();
                    $bulk = [];
                    foreach ($userIds as $uid) {
                        $bulk[] = [
                            'notification_id' => (int) $record->id,
                            'user_id'         => (int) $uid,
                            'created_at'      => $now,
                            'updated_at'      => $now,
                        ];
                    }

                    // идемпотентно — игнорира дупликати според unique индексот
                    DB::table('user_notifications')->insertOrIgnore($bulk);
                }),
            Actions\DeleteAction::make(),
        ];
    }
}
