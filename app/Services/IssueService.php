<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\IssueComment;
use App\Models\IssueMedia;
use Illuminate\Http\UploadedFile;

class IssueService
{
    /**
     * ✅ Враќа сите issues за зградата на тековниот корисник
     */
    public function listForUser($user)
    {
        if (!$user->apartment_id) {
            return []; // ако нема стан, нема зграда
        }

        $buildingId = $user->apartment->building_id;

        return Issue::with(['user:id,name,apartment_id', 'media', 'comments.user:id,name'])
            ->whereHas('user.apartment', function ($q) use ($buildingId) {
                $q->where('building_id', $buildingId);
            })
            ->latest()
            ->get()
            ->map(fn($issue) => $this->transform($issue));
    }

    /**
     * ✅ Детали за конкретно issue (само од иста зграда)
     */
    public function getById($id, $user)
    {
        if (!$user->apartment_id) {
            abort(403, 'User has no apartment');
        }

        $buildingId = $user->apartment->building_id;

        $issue = Issue::with(['user:id,name,apartment_id', 'media', 'comments.user:id,name'])
            ->where('id', $id)
            ->whereHas('user.apartment', function ($q) use ($buildingId) {
                $q->where('building_id', $buildingId);
            })
            ->firstOrFail();

        return $this->transform($issue);
    }

    /**
     * ✅ Креира нов проблем
     */
    public function create(array $data, $user)
    {
        $issue = Issue::create([
            'user_id'     => $user->id,
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'status'      => 'open',
        ]);

        return $this->transform($issue->fresh(['user', 'media', 'comments']));
    }

    /**
     * ✅ Додавање коментар
     */
    public function addComment($issueId, string $text, $user)
    {
        return IssueComment::create([
            'issue_id' => $issueId,
            'user_id'  => $user->id,
            'text'     => $text,
        ]);
    }

    /**
     * ✅ Upload на Image / File
     */
    public function addMedia($issueId, UploadedFile $file, $user)
{
    $path = $file->store("issues/{$issueId}", 'public'); // storage/app/public/issues/{id}/file.jpg

    return IssueMedia::create([
        'issue_id' => $issueId,
        'user_id'  => $user->id,
        'path'     => $path,  // ✅ користиме 'path' – исто како што е во моделот
    ]);
}

    /**
     * ✅ Промена на статус
     */
    public function changeStatus($issueId, string $status)
    {
        $issue = Issue::findOrFail($issueId);
        $issue->status = $status;
        $issue->save();

        return $this->transform($issue->fresh(['user', 'media', 'comments']));
    }

    /**
     * ✅ Форматирање за Frontend (camelCase + full media URL)
     */
    public function transform(Issue $issue): array
    {
        return [
            'id'          => $issue->id,
            'title'       => $issue->title,
            'description' => $issue->description,
            'status'      => $issue->status,
            'created_at'  => $issue->created_at,

            'user' => [
                'id'   => $issue->user?->id,
                'name' => $issue->user?->name,
            ],

            'comments_count' => $issue->comments->count(),
            'comments'       => $issue->comments->map(fn($c) => [
                'id'         => $c->id,
                'text'       => $c->text,
                'created_at' => $c->created_at,
                'user'       => [
                    'id'   => $c->user->id,
                    'name' => $c->user->name,
                ],
            ]),

            'media' => $issue->media->map(fn($m) => [
                'id'         => $m->id,
                'file_url'   => $m->file_url, // 👈 accessor од IssueMedia
                'created_at' => $m->created_at,
            ]),
        ];
    }
}
