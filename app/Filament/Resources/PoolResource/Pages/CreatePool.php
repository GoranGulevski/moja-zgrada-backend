<?php

namespace App\Filament\Resources\PoolResource\Pages;

use App\Filament\Resources\PoolResource;
use Filament\Resources\Pages\CreateRecord;
use App\Events\PoolPublished;
use Illuminate\Support\Facades\Cache;
use App\Services\PushService; // 👈 додаден import

class CreatePool extends CreateRecord
{
    protected static string $resource = PoolResource::class;

    /**
     * ✅ Пред да се креира записот во база
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Кој админ го креира
        $data['user_id'] = auth()->id();

        // Секогаш default = open
        $data['status'] = $data['status'] ?? 'open';
        $data['building_id'] = auth()->user()->building_id;


        return $data;
    }

    /**
     * ✅ После успешно креирање на Pool
     */
    protected function afterCreate(): void
    {
        // 1️⃣ Event за frontend sync
        event(new PoolPublished($this->record));

        // 2️⃣ Flush pool cache ако постои
        if (Cache::getStore() instanceof \Illuminate\Cache\TaggableStore) {
            Cache::tags(['pools'])->flush();
        }

        /**
         * 3️⃣ AUTO-PUSH → Ново гласање
         * Наместо да повторуваме push логика тука,
         * користиме централен PushService.
         */
        app(PushService::class)->votingCreated($this->record);
    }
}
