<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Pool;
use App\Services\PoolService;
use App\Http\Requests\PoolVoteRequest;

class PoolController extends Controller
{
    protected PoolService $service;

    public function __construct(PoolService $service)
    {
        $this->service = $service;
    }

    /**
     * ✅ GET /api/pools?status=open|closed&per_page=10
     * Листа гласања за најавениот корисник (со статус и pagination).
     */
    public function index(Request $request): JsonResponse
    {
        $user   = $request->user();
        $status = $request->query('status');        // 'open' | 'closed' | null
        $per    = (int) ($request->query('per_page', 0));

        $pools = $this->service->listForUser(
            userId: $user->id,
            status: $status,
            perPage: $per ?: null
        );

        return response()->json([
            'data' => $pools,
        ]);
    }

    /**
     * ✅ GET /api/pools/{pool}
     * Детали за одредено гласање со резултати и дали корисникот гласал.
     */
    public function show(Request $request, Pool $pool): JsonResponse
    {
        $user = $request->user();

        $poolWithResults = $this->service->findWithResults(
            poolId: $pool->id,
            userId: $user->id
        );

        return response()->json([
            'data' => $this->service->transform($poolWithResults, $user->id),
        ]);
    }

    /**
     * ✅ POST /api/pools/{pool}/vote
     * Идемпотентно гласање со unique user_id → секој корисник може да гласа еднаш.
     */
    public function vote(PoolVoteRequest $request, Pool $pool): JsonResponse
    {
        $user = $request->user();
        $optionId = (int) $request->validated()['option_id'];

        // ----------------------------------------------------
        // 1️⃣ Гласањето затворено?
        // ----------------------------------------------------
        if ($pool->status === 'closed') {
            return response()->json([
                'status'  => 'closed',
                'message' => 'Гласањето е затворено.',
            ], 400);
        }

        // ----------------------------------------------------
        // 2️⃣ Дали опцијата му припаѓа на ова гласање?
        // ----------------------------------------------------
        $option = $pool->options()->whereKey($optionId)->first();

        if (!$option) {
            return response()->json([
                'status'  => 'invalid_option',
                'message' => 'Невалидна опција за ова гласање.',
            ], 400);
        }

        // ----------------------------------------------------
        // 3️⃣ Дали корисникот веќе гласал?
        // ----------------------------------------------------
        $existingVote = $pool->votes()
            ->where('user_id', $user->id)
            ->first();

        if ($existingVote) {
            return response()->json([
                'status'  => 'already_voted',
                'message' => 'Веќе сте гласале за ова гласање.',
                'data'    => [
                    'vote' => $existingVote,
                    'pool' => $this->service->transform(
                        $pool->fresh(['options', 'votes']),
                        $user->id
                    ),
                ],
            ], 200);
        }

        // ----------------------------------------------------
        // 4️⃣ Креирање на глас
        // ----------------------------------------------------
        try {
            $updatedPool = $this->service->vote(
                poolId: $pool->id,
                optionId: $optionId,
                userId: $user->id
            );
        } catch (\Illuminate\Database\QueryException $e) {

            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                return response()->json([
                    'status'  => 'already_voted',
                    'message' => 'Веќе сте гласале (duplicate detected).',
                ], 200);
            }

            throw $e;
        }

        // ----------------------------------------------------
        // ℹ️ 5️⃣ Нема повеќе increment('votes_count')
        // votes_count и percent се пресметуваат во сервисот
        // ----------------------------------------------------

        // ----------------------------------------------------
        // 6️⃣ Response
        // ----------------------------------------------------
        return response()->json([
            'status'  => 'success',
            'message' => 'Гласот е успешно зачуван.',
            'data'    => $this->service->transform($updatedPool, $user->id),
        ], 201);
    }
}
