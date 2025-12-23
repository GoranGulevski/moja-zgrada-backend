<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIssueRequest;
use App\Http\Requests\AddCommentRequest;
use App\Http\Resources\IssueResource;
use App\Http\Resources\IssueCommentResource;
use App\Http\Resources\IssueMediaResource;
use App\Models\Apartment;
use App\Models\Issue;
use App\Models\IssueComment;
use App\Models\IssueMedia;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use App\Services\IssueStatusService;
use App\Services\PushService;

class IssueController extends Controller
{
    /**
     * Building на тековниот user
     */
    protected function userBuildingId(Request $request): ?int
    {
        $user = $request->user();
        return Apartment::where('id', $user->apartment_id)->value('building_id');
    }

    /**
     * Листа на проблеми
     */
    public function index(Request $request)
    {
        $buildingId = $this->userBuildingId($request);

        $query = Issue::query()
            ->select([
                'id',
                'title',
                'status',
                'priority',
                'user_id',
                'apartment_id',
                'building_id',
                'created_at',
                'updated_at',
            ])
            ->with(['user:id,name', 'media', 'comments.user:id,name'])
            ->withCount(['comments', 'media'])
            ->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))
            ->orderByDesc('created_at');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($priority = $request->query('priority')) {
            $query->where('priority', $priority);
        }

        return IssueResource::collection($query->paginate(10));
    }

    /**
     * Детали
     */
    public function show(Request $request, $id)
    {
        $buildingId = $this->userBuildingId($request);
        $issue = Issue::with([
                'user:id,name,apartment_id',
                'comments.user:id,name',
                'media',
            ])
            ->withCount(['comments', 'media'])
            ->findOrFail($id);

        abort_unless($issue->building_id === $buildingId, 403);

        return new IssueResource($issue);
    }

    /**
     * Креирање нов проблем + PUSH
     */
    public function store(StoreIssueRequest $request)
    {
        $user = $request->user();
        $buildingId = $this->userBuildingId($request);
        $data = $request->validated();

        $issue = Issue::create([
            'title'        => $data['title'],
            'description'  => $data['description'] ?? null,
            'status'       => $data['status'] ?? 'open',
            'priority'     => $data['priority'] ?? 'medium',
            'user_id'      => $user->id,
            'building_id'  => $buildingId ?? config('app.building_id', 1),
            'apartment_id' => $user->apartment_id,
        ]);

        $issue->load(['user:id,name', 'media'])->loadCount(['comments', 'media']);

        // PUSH → сите станари освен авторот
        $recipientIds = User::where('building_id', $issue->building_id)
            ->where('id', '!=', $user->id)
            ->pluck('id')
            ->toArray();

        if (!empty($recipientIds)) {
            PushService::make()
                ->toUsers($recipientIds)
                ->title('🛠️ Нов пријавен проблем')
                ->body($issue->title)
                ->route("/issues/{$issue->id}")
                ->send();
        }

        return (new IssueResource($issue))->response()->setStatusCode(201);
    }

    /**
     * Коментар
     */
    public function addComment(AddCommentRequest $request, $id)
    {
        $user = $request->user();
        $issue = Issue::findOrFail($id);
        Gate::authorize('view', $issue);

        $comment = IssueComment::create([
            'issue_id' => $issue->id,
            'user_id'  => $user->id,
            'body'     => $request->validated()['body'],
        ]);

        $comment->load('user:id,name');

        return response()->json([
            'message' => 'Коментарот е додаден успешно.',
            'comment' => new IssueCommentResource($comment),
        ], 201);
    }

    /**
     * Upload media
     */
    public function addMedia(Request $request, $id)
    {
        $issue = Issue::findOrFail($id);

        $request->validate([
            'file' => ['required', File::image()->max(10 * 1024)],
        ]);

        $uploaded = $request->file('file');
        $storedRelativePath = $uploaded->store('issues/media', 'public');

        $media = IssueMedia::create([
            'issue_id'  => $issue->id,
            'user_id'   => $request->user()->id,
            'file_path' => $storedRelativePath,
            'mime'      => $uploaded->getClientMimeType(),
            'size'      => $uploaded->getSize(),
        ]);

        $issue->load(['user:id,name', 'media'])->loadCount(['comments', 'media']);

        return (new IssueResource($issue))->response()->setStatusCode(201);
    }

    /**
     * ПРОМЕНА НА СТАТУС
     * Ова НЕ праќа PUSH — пушот го праќа IssueStatusService.
     */
    public function changeStatus(Request $request, $id)
    {
        $request->validate([
            'status' => [
                'required',
                Rule::in(['open', 'in-progress', 'resolved', 'closed']),
            ],
        ]);

        $issue = Issue::findOrFail($id);
        Gate::authorize('update', $issue);

        $newStatus = $request->status;

        // Delegirame во централниот сервис
        $success = IssueStatusService::changeStatus($issue, $newStatus);

        if (!$success) {
            return response()->json([
                'message' => 'Недозволена транзиција.',
            ], 422);
        }

        // Новите податоци (веќе пушнати push + update)
        $issue->refresh();
        $issue->load(['user:id,name', 'comments.user:id,name'])->loadCount(['comments', 'media']);

        return new IssueResource($issue);
    }
}
