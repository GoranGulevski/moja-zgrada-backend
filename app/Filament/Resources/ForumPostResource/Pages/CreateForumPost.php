<?php

namespace App\Filament\Resources\ForumPostResource\Pages;

use App\Filament\Resources\ForumPostResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use App\Services\PushService;

class CreateForumPost extends CreateRecord
{
    protected static string $resource = ForumPostResource::class;

    /**
     * Пред креирање:
     * - автоматски го сетира author (user_id)
     * - автоматски го сетира building_id ако моделот го има
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // 🧑‍💼 AUTHOR = тековен логираниот администратор
        $data['user_id'] = Auth::id();

        // 🏢 Ако моделот има building_id → сетирај од корисникот
        if (array_key_exists('building_id', $data)) {
            $data['building_id'] = Auth::user()->building_id ?? null;
        }

        return $data;
    }

    /**
     * После успешно креирање:
     * - испраќа PUSH до сите жители (освен author)
     * - deep-link: /forum/{id}
     */
    protected function afterCreate(): void
    {
        $post = $this->record;

        try {
            // Постот мора да има load-нато building за да ги земеме корисниците
            $post->loadMissing('building.users:id');

            // 🧍‍♂️🧍‍♀️ Сите жители од зградата, освен author
            $userIds =
                $post->building && $post->building->users->count()
                    ? $post->building->users
                        ->where('id', '!=', $post->user_id)
                        ->pluck('id')
                        ->toArray()
                    : [];

            // Ако нема жители → испраќаме само на author (fallback)
            if (empty($userIds)) {
                $userIds = [$post->user_id];
            }

            PushService::push()
                ->title('📝 Нов форум пост')
                ->body("Погледни го постот: {$post->title}")
                ->route("/forum/{$post->id}")
                ->toUsers($userIds)
                ->data([
                    'type'    => 'forum_post_created',
                    'post_id' => $post->id,
                ])
                ->send();
        } catch (\Throwable $e) {
            \Log::error('ForumPost Push Failed (Filament)', [
                'error' => $e->getMessage(),
                'post_id' => $post->id,
            ]);
        }
    }
}
