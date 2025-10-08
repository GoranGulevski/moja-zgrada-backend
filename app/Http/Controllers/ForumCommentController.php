<?php

namespace App\Http\Controllers;

use App\Models\ForumComment;
use Illuminate\Http\Request;
use App\Http\Resources\ForumCommentResource;

class ForumCommentController extends Controller
{
    // 📌 Листа коментари за еден пост
    public function index($postId)
    {
        $comments = ForumComment::with('user')
            ->where('forum_post_id', $postId) // ✅ користи forum_post_id
            ->latest()
            ->get();

        return ForumCommentResource::collection($comments);
    }

    // 📌 Креирање нов коментар
    public function store(Request $request, $postId)
    {
        $data = $request->validate([
            'content' => 'required|string|max:1000',
        ]);

        $comment = ForumComment::create([
            'content'       => $data['content'],
            'forum_post_id' => $postId, // ✅ правилно поле
            'user_id'       => $request->user()->id,
        ]);

        return new ForumCommentResource($comment->load('user'));
    }

    // 📌 Ажурирај коментар (само автор)
    public function update(Request $request, $commentId)
    {
        $comment = ForumComment::findOrFail($commentId);

        if ($request->user()->id !== $comment->user_id) {
            return response()->json(['message' => 'Неовластено'], 403);
        }

        $data = $request->validate([
            'content' => 'required|string|max:1000',
        ]);

        $comment->update(['content' => $data['content']]);

        return new ForumCommentResource($comment);
    }

    // 📌 Избриши коментар (само автор или админ)
    public function destroy(Request $request, $commentId)
    {
        $comment = ForumComment::findOrFail($commentId);

        if ($request->user()->id !== $comment->user_id && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Неовластено'], 403);
        }

        $comment->delete();

        return response()->json(['message' => 'Коментарот е избришан']);
    }
}
