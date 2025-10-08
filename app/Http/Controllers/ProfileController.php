<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Resources\UserResource;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return new UserResource($request->user());
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'nullable|string',
            'phone' => 'nullable|string'
        ]);

        $request->user()->update($data);

        return new UserResource($request->user());
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate(['avatar' => 'required|file|mimes:jpg,jpeg,png']);
        $path = $request->file('avatar')->store('avatars','public');

        $user = $request->user();
        $user->avatar = $path;
        $user->save();

        return response()->json([
            'avatar_url' => url('storage/'.$path)
        ]);
    }
}
