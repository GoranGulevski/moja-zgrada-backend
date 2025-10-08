<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class IssueCommentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'      => $this->id,
            'body'    => $this->body,
            'user'    => new UserResource($this->whenLoaded('user')), // 👈 кој го напишал коментарот
            'created_at' => $this->created_at,
        ];
    }
}
