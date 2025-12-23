<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\PushLog;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class PushNotificationSender
{
    /**
     * Главна entry точка: праќа push според PushLog и го апдејтира логот.
     */
    public function sendFromLog(PushLog $log): void
    {
        // 1) Одреди ги user IDs според target_type
        $userIds = $this->resolveUserIds($log);

        // 2) Земаме device tokens
        $tokens = $this->getTokensForUsers($userIds);

        $sent = 0;
        $failed = 0;

        foreach ($tokens as $token) {
            try {
                // 🔔 TODO: тука ќе ја поврзеш реалната интеграција (Android / iOS / Web)
                // Пример: $this->sendToGateway($token->token, $log);

                Log::info('Simulated push send', [
                    'user_id' => $token->user_id,
                    'device'  => $token->device_type ?? null,
                    'title'   => $log->title,
                ]);

                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error('Push send failed', [
                    'error' => $e->getMessage(),
                    'token' => $token->token ?? null,
                ]);
            }
        }

        $meta = $log->meta ?? [];
        $meta['last_send_at'] = now()->toDateTimeString();
        $meta['last_send_tokens'] = count($tokens);

        $log->update([
            'sent_count'   => $sent,
            'failed_count' => $failed,
            'meta'         => $meta,
        ]);
    }

    /**
     * Ги резолвира user IDs од target_type + полињата во логот.
     */
    protected function resolveUserIds(PushLog $log): array
    {
        // ⚠️ Ова е basic верзија – подоцна можеме да ја адаптираме на твојот реален модел (role, building итн.)
        $query = User::query();

        switch ($log->target_type) {
            case 'all_users':
                // сите корисници
                return $query->pluck('id')->all();

            case 'residents':
                return $query->where('role', 'resident')->pluck('id')->all();

            case 'admins':
                return $query->where('role', 'admin')->pluck('id')->all();

            case 'building':
                // TODO: прилагоди според тоа како ти е поврзана зградата со корисниците
                // Пример ако имаш user->building_id:
                if ($log->building_id) {
                    return $query->where('building_id', $log->building_id)->pluck('id')->all();
                }
                return [];

            case 'user':
                return $log->user_id ? [$log->user_id] : [];

            case 'custom_users':
                return is_array($log->user_ids) ? $log->user_ids : [];

            default:
                return [];
        }
    }

    /**
     * Земаме DeviceToken-и за листа на корисници.
     */
    protected function getTokensForUsers(array $userIds): Collection
    {
        if (empty($userIds)) {
            return collect();
        }

        return DeviceToken::query()
            ->whereIn('user_id', $userIds)
            ->get();
    }

    /**
     * TODO: реално праќање до gateway (FCM / custom provider)
     */
    protected function sendToGateway(string $token, PushLog $log): void
    {
        // Оставено за имплементација во следна фаза
        // без ништо тука → нема да крши код, само нема да праќа реални нотификации.
    }
}
