<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notification;
use App\Models\UserNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Services\FcmPushService;
use App\Services\PushPayloadBuilder;

class NotificationAdminController extends Controller
{
    // POST /api/admin/notifications
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'      => ['required','string','max:255'],
            'body'       => ['required','string'],
            'type'       => ['nullable','string','max:50'],
            'user_ids'   => ['nullable','array'],
            'user_ids.*' => ['integer','exists:users,id'],
            'send_push'  => ['nullable','boolean'],   // 👈 ДОДАДЕНО
        ]);

        $notif = Notification::create([
            'title'      => $data['title'],
            'body'       => $data['body'],
            'type'       => $data['type'] ?? 'info',
            'send_push'  => $data['send_push'] ?? false,   // 👈 ДОДАДЕНО
            'created_by' => $request->user()->id,
        ]);

        $targets = $data['user_ids'] ?? User::query()->pluck('id')->all();

        // Insert user_notifications
        $bulk = [];
        $now = now();

        foreach ($targets as $uid) {
            $bulk[] = [
                'notification_id' => $notif->id,
                'user_id'         => $uid,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        if (!empty($bulk)) {
            DB::table('user_notifications')->insert($bulk);
        }

        // 👇 Ако е вклучен send_push — PUSH FCM со стандарден payload
if ($notif->send_push) {
    $payload = PushPayloadBuilder::adminNotification($notif->id);

    foreach ($targets as $uid) {
        FcmPushService::sendToUser(
            $uid,
            $notif->title,
            $notif->body,
            $payload
        );
    }
}

        return response()->json([
            'ok' => true,
            'notification_id' => $notif->id,
            'targets' => count($targets),
        ]);
    }


    public function send($id)
    {
        return response()->json(['ok' => true, 'id' => (int) $id]);
    }
}
