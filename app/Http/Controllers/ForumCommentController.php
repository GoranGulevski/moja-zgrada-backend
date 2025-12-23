<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\ForumPost;
use App\Models\ForumComment;
use App\Http\Resources\ForumCommentResource;
use App\Services\PushService;

class ForumCommentController extends Controller
{
    protected PushService $push;

    public function __construct(PushService $push)
    {
        $this->push = $push;
    }

    /**
     * 📌 Листинг на коментари за пост (со pagination)
     */
    public function index(Request $request, ForumPost $post): JsonResponse
    {
        $this->authorize('view', $post);

        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(1, min($perPage, 100));

        $comments = ForumComment::query()
            ->where('forum_post_id', $post->id)
            ->with(['user:id,name'])
            ->orderBy('created_at', 'asc')
            ->paginate($perPage);

        return response()->json([
            'data'  => ForumCommentResource::collection($comments),
            'meta'  => [
                'current_page' => $comments->currentPage(),
                'last_page'    => $comments->lastPage(),
                'per_page'     => $comments->perPage(),
                'total'        => $comments->total(),
            ],
            'links' => [
                'next' => $comments->nextPageUrl(),
                'prev' => $comments->previousPageUrl(),
            ],
        ]);
    }

    /**
     * 🆕 Креирање коментар + AUTO-PUSH (автор + други коментатори)
     */
    public function store(Request $request, ForumPost $post): JsonResponse
    {
        // Можеш да користиш custom policy: createComment
        $this->authorize('createComment', $post);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();

        $comment = ForumComment::create([
            'forum_post_id' => $post->id,
            'user_id'       => $user->id,
            'content'       => $validated['content'],
        ]);

        $comment->loadMissing('user:id,name');

        // 🔔 AUTO PUSH – нов коментар
        $this->push->forumCommentCreated($comment);

        return response()->json(
            new ForumCommentResource($comment),
            201
        );
    }

    /**
     * 🗑 Delete comment
     */
    public function destroy(Request $request, ForumComment $comment): JsonResponse
    {
        $this->authorize('delete', $comment);

        $comment->delete();

        return response()->json(['success' => true]);
    }
}
