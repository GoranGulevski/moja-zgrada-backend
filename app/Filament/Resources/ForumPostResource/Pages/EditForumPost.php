<?php

namespace App\Filament\Resources\ForumPostResource\Pages;

use App\Filament\Resources\ForumPostResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditForumPost extends EditRecord
{
    protected static string $resource = ForumPostResource::class;

    /**
     * Пред update:
     * - не дозволува промена на author (user_id)
     * - не дозволува промена на building_id
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // 🔒 Заклучи author
        if (isset($this->record->user_id)) {
            $data['user_id'] = $this->record->user_id;
        }

        // 🔒 Заклучи building_id
        if (isset($this->record->building_id)) {
            $data['building_id'] = $this->record->building_id;
        }

        return $data;
    }

    /**
     * Header actions (Delete only)
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
