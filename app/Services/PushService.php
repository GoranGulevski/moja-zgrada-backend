<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Log;
use App\Services\FcmPushService;
use App\Models\Pool;
use App\Models\User;
use App\Models\ForumPost;
use App\Models\ForumComment;
use Illuminate\Support\Facades\Schema;

/**
 * ⭐ Central Unified Push Notification Builder + Auto Push Events
 *
 * Овој сервис:
 *  - гради push нотификации (builder pattern)
 *  - ги наоѓа DeviceToken-ите за корисниците
 *  - праќа преку FcmPushService::sendToToken()
 *  - има helper методи за auto-push (issues, payments, voting, forum)
 */
class PushService
{
    /**
     * Target user IDs (receivers)
     *
     * @var int[]
     */
    private array $userIds = [];

    private ?string $title = null;
    private ?string $body = null;
    private ?string $route = null;

    /**
     * Extra payload data (се праќа како FCM data[])
     */
    private array $data = [];

    // ---------------------------------------------------------------------
    // FACTORY
    // ---------------------------------------------------------------------

    public static function make(): self
    {
        return new self();
    }

    /**
     * Alias за make() → push()->...
     */
    public static function push(): self
    {
        return new self();
    }

    // ---------------------------------------------------------------------
    // TARGET USERS
    // ---------------------------------------------------------------------

    /**
     * Додај еден корисник како таргет
     */
    public function toUser(int $userId): self
    {
        $this->userIds[] = $userId;
        return $this;
    }

    /**
     * Додај повеќе корисници како таргет
     */
    public function toUsers(array $userIds): self
    {
        $this->userIds = array_merge($this->userIds, $userIds);
        return $this;
    }

    /**
     * Alias за toUser() – за компатибилност со стар код
     */
    public function user(int $userId): self
    {
        return $this->toUser($userId);
    }

    /**
     * Alias за toUsers() – за компатибилност со стар код
     */
    public function users(array $userIds): self
    {
        return $this->toUsers($userIds);
    }

    // ---------------------------------------------------------------------
    // TITLE / BODY / ROUTE / DATA
    // ---------------------------------------------------------------------

    public function title(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function body(string $body): self
    {
        $this->body = $body;
        return $this;
    }

    /**
     * Route што ќе се користи за deep-link во мобилната апликација.
     *
     * Примери:
     *   /issues/16
     *   /payments/42
     *   /voting/5
     *   /forum/10
     */
    public function route(string $route): self
    {
        $this->route = $route;
        return $this;
    }

    /**
     * Дополнителни data полина (ќе бидат FCM data[])
     */
    public function data(array $data): self
    {
        $this->data = array_merge($this->data, $data);
        return $this;
    }

    // ---------------------------------------------------------------------
    // SEND PUSH
    // ---------------------------------------------------------------------

    /**
     * Реално праќање на push нотификација кон сите таргетирани корисници.
     */
    public function send(): array
    {
        if (!$this->title || !$this->body) {
            return ['ok' => false, 'error' => 'Missing title or body.'];
        }

        if (empty($this->userIds)) {
            return ['ok' => false, 'error' => 'No target users specified.'];
        }

        // Normalize
        $this->userIds = array_values(
            array_filter(
                array_unique(array_map('intval', $this->userIds))
            )
        );

        if (empty($this->userIds)) {
            return ['ok' => false, 'error' => 'Normalized user list is empty.'];
        }

        $results = [];

        foreach ($this->userIds as $userId) {
            $tokens = DeviceToken::where('user_id', $userId)->pluck('token')->toArray();

            if (empty($tokens)) {
                Log::warning("⚠️ PushService: User {$userId} has no device tokens");
                $results[$userId] = ['ok' => false, 'error' => 'No device tokens'];
                continue;
            }

            foreach ($tokens as $token) {
                $payloadData = array_merge(
                    [
                        'route' => $this->route ?? '',
                        'title' => $this->title,
                        'body'  => $this->body,
                    ],
                    $this->data
                );

                $response = FcmPushService::sendToToken(
                    $token,
                    $this->title,
                    $this->body,
                    $payloadData
                );

                // ------------------------------------------------------------
                // 🛑 NEW: Auto-remove invalid tokens (UNREGISTERED)
                // ------------------------------------------------------------
                if (
                    isset($response['status'])
                    && $response['status'] === 404
                    && isset($response['response']['error']['details'][0]['errorCode'])
                    && $response['response']['error']['details'][0]['errorCode'] === 'UNREGISTERED'
                ) {
                    Log::warning("🗑 Removing invalid FCM token (UNREGISTERED): {$token}");
                    DeviceToken::where('token', $token)->delete();
                }
                // ------------------------------------------------------------

                if (!($response['ok'] ?? false)) {
                    Log::error("🔥 PushService: FCM send failed", [
                        'token'    => $token,
                        'response' => $response,
                    ]);
                }

                $results[$token] = $response;
            }
        }

        return ['ok' => true, 'results' => $results];
    }

    // ---------------------------------------------------------------------
    // SEND FROM ADMIN PANEL
    // ---------------------------------------------------------------------

    public function sendFromAdmin(\App\Models\PushLog $log): array
    {
        $userIds = [];

        switch ($log->target_type) {
            case 'all_users':
                $userIds = User::pluck('id')->all();
                break;

            case 'residents':
                $userIds = User::role('resident')->pluck('id')->all();
                break;

            case 'admins':
                $userIds = User::role('admin')->pluck('id')->all();
                break;

            case 'building':
                if ($log->building_id) {
                    $userIds = User::where('building_id', $log->building_id)->pluck('id')->all();
                }
                break;

            case 'user':
                if ($log->user_id) {
                    $userIds = [$log->user_id];
                }
                break;

            case 'custom_users':
                $userIds = $log->user_ids ?? [];
                break;
        }

        if (empty($userIds)) {
            return ['ok' => false, 'error' => 'No users resolved.'];
        }

        $tokens = DeviceToken::whereIn('user_id', $userIds)->pluck('token')->toArray();
        $sent   = 0;
        $failed = 0;

        foreach ($tokens as $token) {
            $payload = array_merge(
                [
                    'route' => $log->route ?? '',
                    'title' => $log->title,
                    'body'  => $log->body,
                ],
                $log->data ?? []
            );

            $response = FcmPushService::sendToToken(
                $token,
                $log->title,
                $log->body,
                $payload
            );

            $response['ok'] ? $sent++ : $failed++;
        }

        $log->update([
            'sent_count'   => $sent,
            'failed_count' => $failed,
            'meta'         => [
                'sent_via_admin' => true,
                'tokens'    => count($tokens),
                'timestamp' => now()->toDateTimeString(),
            ],
        ]);

        return ['ok' => true, 'sent' => $sent, 'failed' => $failed];
    }

    // ---------------------------------------------------------------------
    // AUTO PUSH EVENTS (Issues / Payments / Voting / Forum)
    // ---------------------------------------------------------------------

    public function issueCreated($issue): void
    {
        if (!$issue || !$issue->id) return;

        $issue->loadMissing('building.users');

        if (!$issue->building) return;

        $userIds = $issue->building->users()->pluck('users.id')->toArray();
        if (empty($userIds)) return;

        push()
            ->toUsers($userIds)
            ->title('🛠️ Нов пријавен проблем')
            ->body("Кликни за да го видиш проблемот #{$issue->id}")
            ->route("/issues/{$issue->id}")
            ->data(['type' => 'issue_created', 'issue_id' => $issue->id])
            ->send();
    }

    public function issueStatusChanged($issue, string $oldStatus, string $newStatus): void
    {
        if (!$issue || !$issue->id) return;

        $targetUserIds = [];
        if ($issue->user_id) $targetUserIds[] = $issue->user_id;

        $commentUserIds = $issue->comments()->pluck('user_id')->toArray();
        $targetUserIds  = array_unique(array_merge($targetUserIds, $commentUserIds));

        if (empty($targetUserIds)) return;

        push()
            ->toUsers($targetUserIds)
            ->title("🛠️ Промена на статус")
            ->body("Проблемот #{$issue->id} е променет од '{$oldStatus}' во '{$newStatus}'.")
            ->route("/issues/{$issue->id}")
            ->data([
                'type'       => 'issue_status_changed',
                'issue_id'   => $issue->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ])
            ->send();
    }

    public function issueCommentCreated($comment): void
    {
        if (!$comment || !$comment->id) return;

        $comment->loadMissing('issue');
        $issue = $comment->issue;

        if (!$issue || !$issue->id) return;

        $targetUserIds = [];
        if ($issue->user_id) $targetUserIds[] = $issue->user_id;

        $commentUserIds = $issue->comments()
            ->where('user_id', '!=', $comment->user_id)
            ->pluck('user_id')
            ->toArray();

        $targetUserIds = array_unique(array_merge($targetUserIds, $commentUserIds));

        if (empty($targetUserIds)) return;

        push()
            ->toUsers($targetUserIds)
            ->title("💬 Нов коментар на проблем #{$issue->id}")
            ->body("Има нов коментар на проблемот: {$issue->title}")
            ->route("/issues/{$issue->id}")
            ->data([
                'type'       => 'issue_comment_created',
                'issue_id'   => $issue->id,
                'comment_id' => $comment->id,
            ])
            ->send();
    }

    public function paymentCreated($payment): void
    {
        if (!$payment || !$payment->id) return;
        if (!$payment->user_id) return;

        push()
            ->toUser($payment->user_id)
            ->title('💳 Нова сметка')
            ->body("Вашата сметка #{$payment->id} е достапна.")
            ->route("/payments/{$payment->id}")
            ->data([
                'type'       => 'payment_created',
                'payment_id' => $payment->id,
            ])
            ->send();
    }

    // ---------------------------------------------------------------------
    // 📊 VOTING CREATED
    // ---------------------------------------------------------------------

    public function votingCreated(Pool $voting): void
    {
        if (!$voting || !$voting->id) {
            Log::warning('[PushService] votingCreated: missing voting or id');
            return;
        }

        Log::info("TEST-VOTING-CREATED: method triggered", [
            'voting_id' => $voting->id ?? null,
        ]);

        $voting->loadMissing('building');

        if (!$voting->building) {
            Log::warning('[PushService] votingCreated: no building on voting', [
                'voting_id'   => $voting->id,
                'building_id' => $voting->building_id,
            ]);
            return;
        }

        $userIds = $voting->building->users()->pluck('users.id')->toArray();
        if (empty($userIds)) {
            Log::warning('[PushService] votingCreated: building has no users', [
                'voting_id'   => $voting->id,
                'building_id' => $voting->building_id,
            ]);
            return;
        }

        Log::info('[PushService] votingCreated: sending push', [
            'voting_id'   => $voting->id,
            'building_id' => $voting->building_id,
            'user_ids'    => $userIds,
        ]);

        push()
            ->toUsers($userIds)
            ->title('📊 Ново гласање')
            ->body("Погледни го гласањето: {$voting->title}")
            ->route("/voting/{$voting->id}")
            ->data([
                'type'      => 'voting_created',
                'voting_id' => $voting->id,
                'route'     => "/voting/{$voting->id}",
            ])
            ->send();
    }

    // ---------------------------------------------------------------------
    // 📊 VOTING CLOSED
    // ---------------------------------------------------------------------

    public function votingClosed(Pool $voting): void
    {
        if (!$voting || !$voting->id) {
            Log::warning('[PushService] votingClosed: missing voting or id');
            return;
        }

        $voting->loadMissing('building');

        if (!$voting->building) {
            Log::warning('[PushService] votingClosed: no building on voting', [
                'voting_id'   => $voting->id,
                'building_id' => $voting->building_id,
            ]);
            return;
        }

        $userIds = $voting->building->users()->pluck('users.id')->toArray();
        if (empty($userIds)) {
            Log::warning('[PushService] votingClosed: building has no users', [
                'voting_id'   => $voting->id,
                'building_id' => $voting->building_id,
            ]);
            return;
        }

        Log::info('[PushService] votingClosed: sending push', [
            'voting_id'   => $voting->id,
            'building_id' => $voting->building_id,
            'user_ids'    => $userIds,
        ]);

        push()
            ->toUsers($userIds)
            ->title('📊 Гласањето е затворено')
            ->body("Погледни ги резултатите од гласањето: {$voting->title}")
            ->route("/voting/{$voting->id}")
            ->data([
                'type'      => 'voting_closed',
                'voting_id' => $voting->id,
                'route'     => "/voting/{$voting->id}",
            ])
            ->send();
    }

    // ---------------------------------------------------------------------
    // FORUM
    // ---------------------------------------------------------------------

    /**
     * 🔔 Кога се креира нов форум пост
     * Испраќаме на сите корисници од истата зграда (освен авторот)
     */
    public function forumPostCreated(ForumPost $post): void
    {
        if (!$post || !$post->id) {
            return;
        }

        // Ако нема building_id → испраќаме само на авторот (fallback)
        if (!Schema::hasColumn('forum_posts', 'building_id') || !$post->building_id) {
            $this
                ->title('Нов форум пост')
                ->body("Погледни го постот: {$post->title}")
                ->route("/forum/{$post->id}")
                ->user($post->user_id)
                ->data([
                    'type'    => 'forum_post_created',
                    'post_id' => $post->id,
                ])
                ->send();

            return;
        }

        // Главна логика: сите жители од таа зграда
        $post->loadMissing('building.users:id');

        $users = $post->building->users
            ->where('id', '!=', $post->user_id) // не на авторот
            ->pluck('id')
            ->all();

        if (empty($users)) {
            return;
        }

        $this
            ->title('Нов форум пост')
            ->body("Погледни го постот: {$post->title}")
            ->route("/forum/{$post->id}")
            ->users($users)
            ->data([
                'type'    => 'forum_post_created',
                'post_id' => $post->id,
            ])
            ->send();
    }

    /**
     * 🔔 Кога се креира нов коментар на форум пост
     * Испраќаме на:
     *  • авторот на постот
     *  • сите корисници што коментирале претходно
     * (освен корисникот што коментира сега)
     */
    public function forumCommentCreated(ForumComment $comment): void
    {
        if (!$comment || !$comment->id) {
            return;
        }

        $post = $comment->post()->with('user:id')->first();

        if (!$post) {
            return;
        }

        // 1) Авторот на постот (освен ако коментира самиот)
        $recipientIds = [];

        if ($post->user_id !== $comment->user_id) {
            $recipientIds[] = $post->user_id;
        }

        // 2) Сите што имаат претходно коментирано
        $otherCommenters = ForumComment::query()
            ->where('forum_post_id', $post->id)
            ->where('user_id', '!=', $comment->user_id)
            ->distinct()
            ->pluck('user_id')
            ->all();

        $recipientIds = array_unique(array_merge($recipientIds, $otherCommenters));

        if (empty($recipientIds)) {
            return;
        }

        $this
            ->title('Нов коментар')
            ->body("Има нов коментар на постот: {$post->title}")
            ->route("/forum/{$post->id}")
            ->users($recipientIds)
            ->data([
                'type'       => 'forum_comment_created',
                'post_id'    => $post->id,
                'comment_id' => $comment->id,
            ])
            ->send();
    }
}

/**
 * 🌍 Global helper → push()
 *
 * Овозможува да пишуваш:
 *   push()->toUser(...)->title(...)->send();
 */
function push(): PushService
{
    return PushService::make();
}
