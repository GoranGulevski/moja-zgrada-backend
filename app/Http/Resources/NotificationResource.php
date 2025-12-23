<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * Resource за прикажување на нотификации на Dashboard
 * Останува 100% компатибилен со постоечкиот front-end.
 */
class NotificationResource extends JsonResource
{
    public function toArray($request): array
    {
        // Некои API враќаат Notification преку pivot (user_notifications)
        $n = $this->notification ?? $this;

        return [
            'id'             => $this->id, // ID од user_notifications (ако постои)
            'notification_id'=> $n->id ?? null,
            'title'          => $n->title ?? '',
            'body'           => $n->body ?? null,
            'type'           => $n->type ?? null,
            'status'         => $n->status ?? null,
            'read_at'        => $this->read_at ? Carbon::parse($this->read_at)->toISOString() : null,
            'delivered_at'   => $this->delivered_at ? Carbon::parse($this->delivered_at)->toISOString() : null,
            'created_at'     => $n->created_at ? Carbon::parse($n->created_at)->toISOString() : null,
            // 👇 Ново, безбедно поле кое го користи фронтот за `opacity` и стил
            'is_read'        => !empty($this->read_at),
        ];
    }
}
