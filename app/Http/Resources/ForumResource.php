<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ForumResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'            => $this->id,
            'title'         => $this->title,
            'content'       => $this->content,
            'status'        => $this->status, // open / locked

            // 👤 User (сопственик на постот)
            'user'          => $this->whenLoaded('user', function () {
                return [
                    'id'   => $this->user->id,
                    'name' => $this->user->name,
                ];
            }),

            // 📊 Број на коментари (важно за ForumScreen)
            'comments_count' => $this->comments()->count(),

            // ⚠️ Самите коментари ќе се враќаат само ако е вчитана релацијата (на show)
            'comments'      => ForumCommentResource::collection(
                $this->whenLoaded('comments')
            ),

            'created_at'    => $this->created_at?->toDateTimeString(),
            'updated_at'    => $this->updated_at?->toDateTimeString(),
        ];
    }
}
