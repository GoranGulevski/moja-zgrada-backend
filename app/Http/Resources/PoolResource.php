<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PoolResource extends JsonResource
{
    public function toArray($request)
    {
        $user = $request->user();
        $votes = $this->votes ?? collect();

        $totalVotes = $votes->count();
        $userVotedOptionId = optional(
            $votes->firstWhere('user_id', optional($user)->id)
        )->pool_option_id;

        $byOption = $votes->groupBy('pool_option_id')->map->count();

        return [
            'id'                => $this->id,
            'title'             => $this->title,
            'description'       => $this->description,
            'status'            => $this->status, // 'open' | 'closed'
            'totalVotes'        => (int) $totalVotes,
            'userVotedOptionId' => $userVotedOptionId ?? null,

            // ✅ фикс: уедначени полиња
            'options' => $this->options->map(function ($o) use ($byOption, $totalVotes) {
                $votesCount = (int) ($byOption[$o->id] ?? 0);
                $percent = $totalVotes > 0
                    ? round(($votesCount / $totalVotes) * 100, 1)
                    : 0;

                return [
                    'id'       => $o->id,
                    'text'     => $o->text,
                    'votes'    => $votesCount, // <-- сменето од votesCount → votes
                    'percent'  => $percent,
                ];
            })->values(),

            'created_at' => $this->created_at,
        ];
    }
}
