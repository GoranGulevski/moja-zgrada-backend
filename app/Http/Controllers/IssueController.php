<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Issue;
use App\Models\IssueComment;
use App\Models\IssueMedia;
use App\Http\Resources\IssueResource;

class IssueController extends Controller
{
    // 📌 Листа на проблеми (лесна верзија, со филтри и paginate)
    public function index(Request $request)
    {
        $issues = Issue::select('id','title','status','priority','created_at','user_id')
            ->when($request->building_id, fn($q) => $q->where('building_id', $request->building_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->priority, fn($q) => $q->where('priority', $request->priority))
            ->with('user:id,name') // минимален user
            ->latest()
            ->paginate(10);

        return IssueResource::collection($issues);
    }

    // 📌 Детали за еден проблем (со коментари и медиуми)
    public function show($id)
    {
        $issue = Issue::with([
            'user:id,name,email',
            'comments.user:id,name',
            'media',
        ])->findOrFail($id);

        return new IssueResource($issue);
    }

    // 📌 Креирање нов проблем
    public function store(Request $request)
    {
        $data = $request->validate([
            'building_id'   => 'nullable|exists:buildings,id',
            'apartment_id'  => 'nullable|exists:apartments,id',
            'title'         => 'required|string',
            'description'   => 'nullable|string',
            'priority'      => 'nullable|in:low,medium,high'
        ]);

        $issue = Issue::create([
            ...$data,
            'status'  => 'open', // усогласено со enum во миграцијата
            'user_id' => $request->user()->id
        ]);

        return new IssueResource($issue->load(['user']));
    }

    // 📌 Додавање коментар
    public function comment($id, Request $request)
    {
        $request->validate(['body' => 'required|string']);
        $issue = Issue::findOrFail($id);

        $comment = IssueComment::create([
            'issue_id' => $issue->id,
            'user_id'  => $request->user()->id,
            'body'     => $request->body
        ]);

        return response()->json([
            'id'   => $comment->id,
            'body' => $comment->body,
            'user' => [
                'id'   => $request->user()->id,
                'name' => $request->user()->name
            ]
        ]);
    }

    // 📌 Upload на медиум
    public function uploadMedia($id, Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:jpg,jpeg,png']);
        $issue = Issue::findOrFail($id);

        $path = $request->file('file')->store('issues', 'public');

        $media = IssueMedia::create([
            'issue_id'  => $issue->id,
            'file_path' => $path,
            'mime_type' => $request->file('file')->getMimeType(),
            'user_id'   => $request->user()->id // ✅ правилна колона
        ]);

        return response()->json([
            'id'       => $media->id,
            'file_url' => url('storage/' . $media->file_path)
        ]);
    }
}
