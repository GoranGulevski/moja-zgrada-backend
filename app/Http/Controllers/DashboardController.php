<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Issue;
use App\Models\Payment;
use App\Models\ForumPost;
use App\Services\PoolService;
use App\Services\NotificationService;
use App\Http\Resources\NotificationResource;

class DashboardController extends Controller
{
    protected PoolService $pools;
    protected NotificationService $notifications;

    public function __construct(PoolService $pools, NotificationService $notifications)
    {
        $this->pools = $pools;
        $this->notifications = $notifications;
    }

    /**
     * ✅ GET /api/dashboard
     * Централизиран endpoint за HomeScreen податоци.
     * Враќа кеширани (60 секунди) агрегирани податоци за најавениот корисник:
     * - notifications
     * - issues
     * - payments
     * - votings (pools)
     * - forumPosts
     * - openIssues / unpaidCount
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $cacheKey = "dashboard_user_{$user->id}";

        // 🔹 Започни мерење на времето на извршување
        $start = microtime(true);

        // ⚙️ Краток TTL кеш (60 секунди), за оптимален баланс меѓу точност и перформанси
        $response = Cache::remember($cacheKey, now()->addSeconds(60), function () use ($user) {

            /* ────────────────────────────────
             * 1️⃣ Notifications (последни 5)
             * ──────────────────────────────── */
            $notifications = NotificationResource::collection(
                $this->notifications->forDashboard($user->id, 5)
            );

            /* ────────────────────────────────
             * 2️⃣ Issues (последни 5)
             * ──────────────────────────────── */
            $issues = Issue::query()
                ->select('id', 'title', 'status', 'user_id', 'created_at')
                ->withCount(['comments', 'media'])
                ->with(['media:id,issue_id,file_path'])
                ->where('user_id', $user->id)
                ->latest()
                ->limit(5)
                ->get();

            /* ────────────────────────────────
             * 3️⃣ Payments (последни 5)
             * ──────────────────────────────── */
            $payments = Payment::query()
                ->select('id', 'amount', 'status', 'created_at', 'paid_at')
                ->where('user_id', $user->id)
                ->latest()
                ->limit(5)
                ->get();

            /* ────────────────────────────────
             * 4️⃣ Votings (Pools) преку сервис
             * ──────────────────────────────── */
            $votings = collect($this->pools->listForUser($user->id, null))
                ->take(2)
                ->map(fn($p) => $this->pools->transform($p, $user->id))
                ->values();

            /* ────────────────────────────────
             * 5️⃣ Forum posts (последни 5)
             * ──────────────────────────────── */
            $forumPosts = ForumPost::query()
                ->select('id', 'title', 'user_id', 'created_at')
                ->with(['user:id,name,apartment_id'])
                ->latest()
                ->limit(5)
                ->get();

            /* ────────────────────────────────
             * 6️⃣ Агрегирани броеви (реални, не кеширани)
             * ──────────────────────────────── */
            $openIssues = Issue::query()
                ->where('user_id', $user->id)
                ->where('status', 'open')
                ->count();

            // ✅ Број на неплатени сметки (status != 'paid' или paid_at null)
            $unpaidCount = Payment::query()
                ->where('user_id', $user->id)
                ->where(function ($q) {
                    $q->whereNull('paid_at')
                      ->orWhereNotIn('status', ['paid']);
                })
                ->count();

            /* ────────────────────────────────
             * 7️⃣ Финален Response
             * ──────────────────────────────── */
            return response()->json([
                'me' => $user,
                'notifications' => $notifications,
                'issues' => $issues,
                'payments' => $payments,
                'votings' => $votings,
                'forumPosts' => $forumPosts,
                'openIssues' => $openIssues,
                'unpaidCount' => $unpaidCount,
            ]);
        });

        // 🔹 Измери изминато време и логирај во Laravel log
        $time = round((microtime(true) - $start) * 1000, 2);
        \Log::info("DASHBOARD_METRIC: user={$user->id} time={$time}ms");

        return $response;
    }
}
