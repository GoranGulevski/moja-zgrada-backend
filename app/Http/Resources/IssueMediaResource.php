<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class IssueMediaResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'       => $this->id,
            'file_url' => url('storage/' . $this->file_path),
            'mime_type'=> $this->mime_type,
            'user'     => new UserResource($this->whenLoaded('user')), // 👈 кој ја прикачил сликата
            'created_at' => $this->created_at,
        ];
    }
}
