<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;
use App\Models\ForumPost;
use App\Http\Resources\ForumPostResource;
use App\Services\PushService;

class ForumController extends Controller
{
    protected PushService $push;

    public function __construct(PushService $push)
    {
        $this->push = $push;
    }

    /**
     * 📌 Листинг на forum posts (со pagination + search + status)
     */
    public function index(Request $request): JsonResponse
    {
        $user   = $request->user();
        $status = $request->query('status');
        $search = $request->query('search');

        $perPage = (int) $request->query('per_page', 10);
        $perPage = max(1, min($perPage, 50));

        $query = ForumPost::query()
            ->with(['user:id,name'])
            ->withCount('comments')
            ->status($status)
            ->search($search);

        // Опционално филтрирање по building ако постои колоната и user има building_id
        if ($user && Schema::hasColumn('forum_posts', 'building_id') && Schema::hasColumn('users', 'building_id')) {
            if (!empty($user->building_id)) {
                $query->where('building_id', $user->building_id);
            }
        }

        $posts = $query->orderByDesc('created_at')->paginate($perPage);

        return response()->json([
            'data'  => ForumPostResource::collection($posts),
            'meta'  => [
                'current_page' => $posts->currentPage(),
                'last_page'    => $posts->lastPage(),
                'per_page'     => $posts->perPage(),
                'total'        => $posts->total(),
            ],
            'links' => [
                'next' => $posts->nextPageUrl(),
                'prev' => $posts->previousPageUrl(),
            ],
        ]);
    }

    /**
     * 📌 Detalен пост
     */
    public function show(Request $request, ForumPost $post): JsonResponse
    {
        $this->authorize('view', $post);

        $post->loadMissing('user:id,name')
             ->loadCount('comments');

        return response()->json(
            new ForumPostResource($post)
        );
    }

    /**
     * 🆕 Креирање пост
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', ForumPost::class);

        $validated = $request->validate([
            'title'   => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
        ]);

        $user = $request->user();

        $data = [
            'title'   => $validated['title'],
            'content' => $validated['content'],
            'status'  => 'open',
            'user_id' => $user->id,
        ];

        // Ако има building_id на user и колоната постои → пополни
        if ($user && property_exists($user, 'building_id') && Schema::hasColumn('forum_posts', 'building_id')) {
            $data['building_id'] = $user->building_id;
        }

        $post = ForumPost::create($data);
        $post->loadMissing('user:id,name')->loadCount('comments');

        // 🔔 AUTO PUSH – Forum пост креиран
        $this->push->forumPostCreated($post);

        return response()->json(
            new ForumPostResource($post),
            201
        );
    }

    /**
     * ✏️ Update на пост
     */
    public function update(Request $request, ForumPost $post): JsonResponse
    {
        $this->authorize('update', $post);

        $validated = $request->validate([
            'title'   => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'status'  => ['sometimes', 'required', 'in:open,closed'],
        ]);

        $post->fill($validated);
        $post->save();

        $post->loadMissing('user:id,name')->loadCount('comments');

        return response()->json(
            new ForumPostResource($post)
        );
    }

    /**
     * 🗑 Delete
     */
    public function destroy(Request $request, ForumPost $post): JsonResponse
    {
        $this->authorize('delete', $post);

        $post->delete();

        return response()->json(['success' => true]);
    }
}
