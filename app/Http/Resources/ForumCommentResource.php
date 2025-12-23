<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ForumCommentResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'        => $this->id,
            'post_id'   => $this->forum_post_id,
            'content'   => $this->content,
            'user'      => $this->relationLoaded('user') && $this->user
                ? [
                    'id'   => $this->user->id,
                    'name' => $this->user->name,
                  ]
                : null,
            'created_at'=> optional($this->created_at)->toIso8601String(),
        ];
    }
}
