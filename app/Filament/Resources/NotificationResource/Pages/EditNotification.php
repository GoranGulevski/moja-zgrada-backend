<?php

namespace App\Filament\Resources\NotificationResource\Pages;

use App\Filament\Resources\NotificationResource;
use Filament\Resources\Pages\EditRecord;

class EditNotification extends EditRecord
{
    protected static string $resource = NotificationResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // не дозволуваме променa на примателите преку edit
        unset($data['user_ids']);
        return $data;
    }
}
