<?php

namespace App\Services;

use App\Models\Issue;
use Illuminate\Support\Facades\Cache;

class IssueStatusService
{
    public static function changeStatus(Issue $issue, string $newStatus): bool
    {
        $oldStatus = $issue->status;

        // Allowed transitions – исто како во IssueController
        $allowed = [
            'open'         => ['in-progress', 'closed'],
            'in-progress'  => ['open', 'resolved', 'closed'],
            'resolved'     => ['open'],
            'closed'       => ['open'],
        ];

        if (!in_array($newStatus, $allowed[$oldStatus] ?? [])) {
            return false;
        }

        // 1️⃣ Update
        $issue->update(['status' => $newStatus]);

        // 2️⃣ Reload
        $issue->load(['user:id,name'])->loadCount(['comments', 'media']);

        // 3️⃣ Cache clean
        Cache::forget("dashboard_user_{$issue->user_id}");

        // 4️⃣ Push notification (исто како backend)
        if (function_exists('push')) {
            $userIds = [$issue->user_id];

            $commenters = $issue->comments()
                ->pluck('user_id')
                ->unique()
                ->toArray();

            $userIds = array_unique(array_merge($userIds, $commenters));

            push()
                ->toUsers($userIds)
                ->title('🛠️ Промена на статус на проблем')
                ->body("Проблемот #{$issue->id} сега е: {$issue->status}")
                ->route("/issues/{$issue->id}")
                ->data([
                    'type'     => 'issue_status_changed',
                    'issue_id' => $issue->id,
                    'status'   => $issue->status,
                ])
                ->send();
        }

        return true;
    }
}
