<?php

namespace App\Filament\Resources\IssueResource\Pages;

use App\Filament\Resources\IssueResource;
use Filament\Resources\Pages\EditRecord;
use App\Models\Issue;
use App\Services\IssueStatusService;
use Filament\Notifications\Notification;

class EditIssue extends EditRecord
{
    protected static string $resource = IssueResource::class;

    /**
     * Го чуваме стариот статус пред да се пополни формата,
     * за да знаеме дали има реална промена.
     */
    protected ?string $previousStatus = null;

    /**
     * Фаќаме стар статус пред Filament да ја пополни формата.
     */
    protected function beforeFill(): void
    {
        /** @var Issue $issue */
        $issue = $this->record;
        $this->previousStatus = $issue->status;
    }

    /**
     * Тука ја пресретнуваме формата пред да се запише.
     * Ако статусот е променет → ја повикуваме
     * централизирана логика IssueStatusService::changeStatus()
     * која:
     *   - валидира транзиција
     *   - го менува статусот
     *   - чисти кеш
     *   - праќа PUSH нотификации
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Issue $issue */
        $issue = $this->record;

        $oldStatus = $this->previousStatus ?? $issue->status;
        $newStatus = $data['status'] ?? $oldStatus;

        // Нема промена на статус → ништо посебно
        if ($newStatus === $oldStatus) {
            return $data;
        }

        // Обиди се да смениш статус преку сервисот
        $ok = IssueStatusService::changeStatus($issue, $newStatus);

        if (! $ok) {
            // Недозволена транзиција → вратиме стар статус во формата
            $data['status'] = $oldStatus;

            Notification::make()
                ->danger()
                ->title('Недозволена промена на статус.')
                ->body("Од '{$oldStatus}' не може да се оди во '{$newStatus}'.")
                ->send();

            return $data;
        }

        // Успешно менување (сервисот веќе го апдејтирал моделот и пушнал PUSH)
        // ја синхронизираме формата со новиот статус
        $data['status'] = $issue->status;

        return $data;
    }

    /**
     * По успешно save (веќе пројдено низ сервисот)
     */
    protected function afterSave(): void
    {
        Notification::make()
            ->success()
            ->title('Проблемот е успешно ажуриран.')
            ->send();
    }
}
