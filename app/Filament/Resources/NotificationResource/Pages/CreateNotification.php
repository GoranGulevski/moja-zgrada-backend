<?php

namespace App\Filament\Resources\NotificationResource\Pages;

use App\Filament\Resources\NotificationResource;
use App\Models\User;
use App\Services\FcmPushService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;
use App\Services\PushPayloadBuilder;


class CreateNotification extends CreateRecord
{
    protected static string $resource = NotificationResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        return $data;
    }

    protected function afterCreate(): void
    {
        $data = $this->form->getState(); // full form data including send_push, title, body

        // -----------------------------------------------------------
        // 1. Prepare user targets
        // -----------------------------------------------------------
        $userIds = $data['user_ids'] ?? [];

        if (empty($userIds)) {
            // If no specific users picked → send to all tenants
            $userIds = User::query()->pluck('id')->all();
        } else {
            // Clean, unique integers
            $userIds = array_values(array_unique(array_map('intval', (array) $userIds)));
        }

        if (empty($userIds)) {
            return;
        }

        // -----------------------------------------------------------
        // 2. Create user_notification records (existing logic)
        // -----------------------------------------------------------
        $now = now();
        $bulk = [];

        foreach ($userIds as $uid) {
            $bulk[] = [
                'notification_id' => (int) $this->record->id,
                'user_id'         => (int) $uid,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        DB::table('user_notifications')->insertOrIgnore($bulk);

        // -----------------------------------------------------------
        // 3. Optional PUSH Notification
        // -----------------------------------------------------------
        if (!empty($userIds) && ($data['send_push'] ?? false)) {
            $title   = $this->record->title;
            $body    = $this->record->body ?? '';
            $payload = PushPayloadBuilder::adminNotification($this->record->id);
        
            foreach ($userIds as $userId) {
                FcmPushService::sendToUser(
                    $userId,
                    $title,
                    $body,
                    $payload
                );
            }
        }
    }
}
