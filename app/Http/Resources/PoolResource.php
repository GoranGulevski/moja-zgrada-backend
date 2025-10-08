<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PoolResource extends JsonResource
{
    public function toArray($request)
    {
        $user = $request->user();

        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'status'      => $this->status,
            'total_votes' => $this->responses()->count(),
            'user_voted'  => $user ? $this->responses()->where('user_id', $user->id)->exists() : false,
            'user'        => $this->whenLoaded('user', fn() => [
                'id'   => $this->user->id,
                'name' => $this->user->name,
            ]),
            'options'     => PoolOptionResource::collection(
                $this->whenLoaded('options')
            ),
            'created_at'  => $this->created_at,
        ];
    }
}
