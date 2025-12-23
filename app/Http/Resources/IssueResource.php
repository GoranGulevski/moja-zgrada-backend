<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class IssueResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'status'      => $this->status,
            'priority'    => $this->priority,
            'created_at'  => $this->created_at,
            'updated_at'  => $this->updated_at,

            // 🧩 Вклучи бројачи за коментари и медиуми
            'comments_count' => $this->when(isset($this->comments_count), (int) $this->comments_count, 0),
            'media_count'    => $this->when(isset($this->media_count), (int) $this->media_count, 0),

            // 👤 Корисник кој го пријавил проблемот
            'user' => [
                'id'   => optional($this->user)->id,
                'name' => optional($this->user)->name,
            ],

            // 🖼️ Медиуми и коментари
            'media'    => IssueMediaResource::collection($this->whenLoaded('media')),
            'comments' => IssueCommentResource::collection($this->whenLoaded('comments')),
        ];
    }
}
