<?php

namespace App\Filament\Resources\PushNotificationResource\Pages;

use App\Filament\Resources\PushNotificationResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\PushLog;
use App\Services\PushService;

class CreatePushNotification extends CreateRecord
{
    protected static string $resource = PushNotificationResource::class;

    /**
     * 🟦 Пред да се креира логот
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // 🟩 Ако користиме custom_users → user_ids_raw → конверзија во array
        if (($data['target_type'] ?? null) === 'custom_users') {
            if (!empty($data['user_ids_raw'])) {
                $ids = array_filter(array_map('intval', explode(',', $data['user_ids_raw'])));
                $data['user_ids'] = $ids;
            }
        }

        unset($data['user_ids_raw']);

        return $data;
    }

    /**
     * 🟦 После успешно креирање на лог
     */
    protected function afterCreate(): void
    {
        /** @var PushLog $log */
        $log = $this->record;

        // 🟦 Користиме реален PushService → ист engine како auto-push
        $service = new PushService();
        $service->sendFromAdmin($log);

        // Опционално: toast (ако сакаш)
        // $this->notify('success', 'Push notification sent.');
    }

    /**
     * 🟦 После Create → врати на листата (UX-friendly)
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
