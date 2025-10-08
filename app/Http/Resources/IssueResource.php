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
            
            // description само ако бараме детали (load-нати comments или media)
            'description' => $this->when(
                $this->relationLoaded('comments') || $this->relationLoaded('media'),
                $this->description
            ),

            'status'      => $this->status,
            'priority'    => $this->priority,

            // user: само ако е load-нат
            'user'        => $this->when($this->relationLoaded('user'), function () {
                return [
                    'id'   => $this->user->id,
                    'name' => $this->user->name,
                ];
            }),

            // comments: само ако се load-нати
            'comments'    => $this->when(
                $this->relationLoaded('comments'),
                fn() => IssueCommentResource::collection($this->comments)
            ),

            // media: само ако е load-нато
            'media'       => $this->when(
                $this->relationLoaded('media'),
                fn() => IssueMediaResource::collection($this->media)
            ),

            'created_at'  => $this->created_at,
        ];
    }
}
