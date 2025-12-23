<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PoolOptionResource extends JsonResource
{
    public function toArray($request)
{
    return [
        'id'    => $this->id,
        'text'  => $this->text,
        'votes' => $this->votes->count(), // ✅ број на гласови

        'voteDetails' => $this->votes->map(fn($v) => [
            'id'        => $v->id,
            'user_id'   => $v->user_id,
            'pool_option_id' => $v->pool_option_id,
        ]),
    ];
}
}
