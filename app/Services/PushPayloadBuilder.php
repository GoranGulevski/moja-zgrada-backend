<?php

namespace App\Services;

/**
 * Стандарден формат за FCM data payload-и што фронтендот ги очекува.
 *
 * ВАЖНО:
 *  - Секогаш испраќаме `type` и `route`.
 *  - Дополнителни податоци (entity, entity_id, meta...) се дозволени.
 */
class PushPayloadBuilder
{
    /**
     * General admin notification (Filament + Admin API)
     * Отвора Notifications таб.
     */
    public static function adminNotification(int $notificationId): array
    {
        return [
            'type'            => 'admin_notification',
            'entity'          => 'notification',
            'entity_id'       => $notificationId,
            'notification_id' => $notificationId,
            // Deep-link: отвори ја листата на нотификации
            'route'           => 'notifications',
        ];
    }

    /**
     * Плаќање – детал на сметка
     * route: "payments/{id}"
     */
    public static function paymentCreated(int $paymentId): array
    {
        return [
            'type'      => 'payment_created',
            'entity'    => 'payment',
            'entity_id' => $paymentId,
            'route'     => "payments/{$paymentId}",
        ];
    }

    /**
     * Пријавен проблем (Issue)
     * route: "issues/{id}"
     */
    public static function issueCreated(int $issueId): array
    {
        return [
            'type'      => 'issue_created',
            'entity'    => 'issue',
            'entity_id' => $issueId,
            'route'     => "issues/{$issueId}",
        ];
    }

    /**
     * Отворено гласање (Pool/Voting)
     * route: "voting/{id}"
     */
    public static function votingOpened(int $poolId): array
    {
        return [
            'type'      => 'voting_opened',
            'entity'    => 'voting',
            'entity_id' => $poolId,
            'route'     => "voting/{$poolId}",
        ];
    }

    /**
     * Форум пост
     * route: "forum/{id}"
     */
    public static function forumPost(int $postId): array
    {
        return [
            'type'      => 'forum_post',
            'entity'    => 'forum',
            'entity_id' => $postId,
            'route'     => "forum/{$postId}",
        ];
    }
}
