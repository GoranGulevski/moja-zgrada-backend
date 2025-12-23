<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;

class NotificationService
{
    /**
     * Враќа последни $limit нотификации за даден user со информација за прочитаност.
     * Селектираме read_at преку join за стабилно/брзо вчитување (Eloquent-first, без DB::table).
     */
    public function forDashboard(int $userId, int $limit = 5): Collection
    {
        /** @var Builder $query */
        $query = Notification::query()
            ->join('user_notifications', 'notifications.id', '=', 'user_notifications.notification_id')
            ->where('user_notifications.user_id', $userId)
            ->orderByDesc('notifications.created_at')
            ->limit($limit)
            ->select([
                'notifications.*',
                'user_notifications.read_at as pivot_read_at',
            ]);

        // Напомена: враќаме колекција на Notification модели со дополнително поле pivot_read_at
        return $query->get()->each(function ($n) {
            // обезбеди динамичен accessor ако се користи во ресурс
            if (!isset($n->pivot_read_at)) {
                $n->pivot_read_at = null;
            }
        });
    }
}
