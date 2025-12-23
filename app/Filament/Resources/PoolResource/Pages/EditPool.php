<?php

namespace App\Filament\Resources\PoolResource\Pages;

use App\Filament\Resources\PoolResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Resources\PoolResource\Widgets\PoolResultsChart;
use App\Events\PoolPublished;
use Illuminate\Support\Facades\Cache;
use App\Services\PushService; // 👈 додаден import

class EditPool extends EditRecord
{
    protected static string $resource = PoolResource::class;

    /**
     * Стар статус – важно за votingClosed
     */
    private ?string $oldStatus = null;

    public function mount($record): void
    {
        parent::mount($record);

        // Зачувуваме реален претходен статус
        $this->oldStatus = $this->record->status;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            PoolResultsChart::class,
        ];
    }

    /**
     * Пред зачувување
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (!isset($data['status']) || empty($data['status'])) {
            $data['status'] = 'open';
        }

        if (!isset($data['user_id']) || empty($data['user_id'])) {
            $data['user_id'] = auth()->id();
        }

        return $data;
    }

    /**
     * После успешно зачувување
     */
    protected function afterSave(): void
    {
        // 1️⃣ Event → frontend sync / polling
        event(new PoolPublished($this->record));

        // 2️⃣ Flush cache (ако користиш tags)
        if (Cache::getStore() instanceof \Illuminate\Cache\TaggableStore) {
            Cache::tags(['pools'])->flush();
        }

        // 3️⃣ AUTO-PUSH: open → closed
        $newStatus = $this->record->status;

        if ($this->oldStatus === 'open' && $newStatus === 'closed') {
            // Наместо директен push(), користиме PushService
            app(PushService::class)->votingClosed($this->record);
        }
    }
}
