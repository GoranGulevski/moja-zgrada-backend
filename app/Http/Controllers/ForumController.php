<?php

namespace App\Http\Controllers;

use App\Models\ForumPost;
use Illuminate\Http\Request;
use App\Http\Resources\ForumResource;

class ForumController extends Controller
{
    // 📌 Листа постови
    public function index()
    {
        $posts = ForumPost::with('user')->latest()->paginate(10);
        return ForumResource::collection($posts);
    }

    // 📌 Детали за еден пост
    public function show($id)
    {
        $post = ForumPost::with(['user', 'comments.user'])->findOrFail($id);
        return new ForumResource($post);
    }

    // 📌 Креирање нов пост
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'   => 'required|string|max:255',
            'content' => 'required|string',
        ]);

        $post = ForumPost::create([
            'title'   => $data['title'],
            'content' => $data['content'],
            'user_id' => $request->user()->id,
        ]);

        return new ForumResource($post->load('user','comments'));
    }

    // 📌 Заклучи пост (опција за админ)
    public function lock($id)
    {
        $post = ForumPost::findOrFail($id);
        $post->update(['status' => 'locked']);
        return new ForumResource($post);
    }

    // 📌 Избриши пост (soft delete?)
    public function destroy($id)
    {
        $post = ForumPost::findOrFail($id);
        $post->delete();
        return response()->json(['message' => 'Постот е избришан']);
    }
}
