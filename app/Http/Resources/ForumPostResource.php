<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ForumPostResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'             => $this->id,
            'title'          => $this->title,
            'content'        => $this->content,
            'status'         => $this->status,
            'comments_count' => (int) ($this->comments_count ?? 0),

            // ✅ ДОДАДЕНО: user_id за фронтенд да знае кој е авторот
            'user_id'        => $this->user_id,

            'user'           => $this->relationLoaded('user') && $this->user
                ? [
                    'id'   => $this->user->id,
                    'name' => $this->user->name,
                  ]
                : null,
            'created_at'     => optional($this->created_at)->toIso8601String(),
        ];
    }
}
