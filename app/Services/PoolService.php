<?php

namespace App\Services;

use App\Models\Pool;
use App\Models\PoolOption;
use App\Models\PoolVote;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\PushService;

class PoolService
{
    /**
     * Единечно гласање со резултати и опцијата на корисникот.
     */
    public function findWithResults(int $poolId, int $userId): Pool
    {
        $pool = Pool::with([
            'options:id,pool_id,text',
            'votes:id,pool_id,pool_option_id,user_id'
        ])->findOrFail($poolId);

        $totalVotes = $pool->votes->count();
        $byOption = $pool->votes->groupBy('pool_option_id')->map->count();

        $pool->total_votes = $totalVotes;
        $pool->user_voted_option_id = optional(
            $pool->votes->firstWhere('user_id', $userId)
        )->pool_option_id;

        $pool->options->transform(function (PoolOption $opt) use ($byOption, $totalVotes) {
            $count = (int) ($byOption[$opt->id] ?? 0);
            $opt->votes_count = $count;
            $opt->percent = $totalVotes > 0 ? round(($count / $totalVotes) * 100, 1) : 0;
            return $opt;
        });

        return $pool;
    }

    /**
     * 🔁 Auto-close истечени гласања (без cron)
     *
     * Се повикува секој пат кога клиентот го вика listForUser()
     * односно кога се отвора Voting Screen.
     */
    public function autoCloseExpired(): void
    {
        $expired = Pool::where('status', 'open')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        if ($expired->isEmpty()) {
            return;
        }

        foreach ($expired as $voting) {
            $oldStatus = $voting->status;

            $voting->status = 'closed';
            $voting->save();

            Log::info('[PoolService] AUTO-CLOSE voting', [
                'pool_id'    => $voting->id,
                'old_status' => $oldStatus,
                'expires_at' => $voting->expires_at,
            ]);

            // ✅ Push до сите корисници во зградата дека гласањето е затворено
            try {
                app(PushService::class)->votingClosed($voting);
            } catch (\Throwable $e) {
                Log::error('[PoolService] Failed to send votingClosed push', [
                    'pool_id' => $voting->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Листа на сите гласања со минимални агрегати.
     */
    public function listForUser(
        int $userId,
        ?string $status = null,
        ?int $perPage = null
    ) {
        // 🔥 1) Пред да ги вратиме гласањата → затвори ги истечените
        $this->autoCloseExpired();

        // 🔥 2) Потоа нормално врати листа
        $query = Pool::query()
            ->with([
                'options:id,pool_id,text',
                'votes:id,pool_id,pool_option_id,user_id'
            ])
            ->latest();

        if ($status) {
            $query->where('status', $status);
        }

        // 👉 paginate ако е побарано
        $pools = $perPage
            ? $query->paginate($perPage)
            : $query->get();

        // 👉 обработка на резултатите (и paginate и collection)
        $items = $perPage ? $pools->getCollection() : $pools;

        foreach ($items as $pool) {
            $totalVotes = $pool->votes->count();
            $pool->total_votes = $totalVotes;

            $pool->user_voted_option_id = optional(
                $pool->votes->firstWhere('user_id', $userId)
            )->pool_option_id;

            $pool->options->transform(function (PoolOption $opt) use ($pool, $totalVotes) {
                $count = $pool->votes->where('pool_option_id', $opt->id)->count();
                $opt->votes_count = $count;
                $opt->percent = $totalVotes > 0 ? round(($count / $totalVotes) * 100, 1) : 0;
                return $opt;
            });
        }

        return $pools;
    }

    /**
     * Запиши глас: 1 гласач по гласање (upsert).
     */
    public function vote(int $poolId, int $optionId, int $userId): Pool
    {
        return DB::transaction(function () use ($poolId, $optionId, $userId) {
            $pool = Pool::lockForUpdate()->findOrFail($poolId);
            abort_if($pool->status !== 'open', 422, 'Анкетата е затворена.');

            // точен where
            $option = PoolOption::where('pool_id', $poolId)
                ->where('id', $optionId)
                ->firstOrFail();

            // upsert
            PoolVote::updateOrCreate(
                [
                    'pool_id' => $pool->id,
                    'user_id' => $userId,
                ],
                [
                    'pool_option_id' => $option->id,
                ]
            );

            return $this->findWithResults($poolId, $userId);
        });
    }

    /**
     * DTO за frontend.
     */
    public function transform(Pool $pool, int $userId): array
    {
        if (!isset($pool->total_votes) || !isset($pool->user_voted_option_id)) {
            $pool = $this->findWithResults($pool->id, $userId);
        }

        return [
            'id' => $pool->id,
            'title' => $pool->title,
            'description' => $pool->description,
            'status' => $pool->status,
            'totalVotes' => (int) ($pool->total_votes ?? 0),
            'userVotedOptionId' => $pool->user_voted_option_id,
            'options' => $pool->options->map(fn (PoolOption $o) => [
                'id' => $o->id,
                'text' => $o->text,
                'votes' => (int) ($o->votes_count ?? 0),
                'percent' => (float) ($o->percent ?? 0),
                'userVoted' => $o->id === $pool->user_voted_option_id,
            ])->values()->all(),
            'created_at' => $pool->created_at,
        ];
    }
}
