<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class MeController extends Controller
{
    protected ProfileService $profile;

    public function __construct(ProfileService $profile)
    {
        $this->profile = $profile;
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        // ⭐ Update user via ProfileService
        $user = $this->profile->update($request->user(), $request->validated());

        // ⭐ CRITICAL FIX: Invalidate Dashboard Cache
        Cache::forget('dashboard:' . $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'user'    => $user,
        ]);
    }
}
