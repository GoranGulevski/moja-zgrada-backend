<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PoolOptionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'      => $this->id,
            'text'    => $this->text,
            'votes'   => $this->responses()->count(),
            'responses' => PoolResponseResource::collection(
                $this->whenLoaded('responses')
            ),
        ];
    }
}
