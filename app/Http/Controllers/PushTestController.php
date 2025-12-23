<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FcmPushService;

class PushTestController extends Controller
{
    /**
     * POST /api/push/test
     *
     * Тест пуш нотификација кон директен FCM token.
     * Поддржува и data + notification.
     */
    public function sendTest(Request $request)
    {
        // -------------------------------
        // 1) Validate input
        // -------------------------------
        $data = $request->validate([
            'token'        => ['required', 'string'],
            'notification' => ['nullable', 'array'],
            'data'         => ['nullable', 'array'],
        ]);

        $token = $data['token'];
        $notification = $data['notification'] ?? [
            'title' => '🚀 Test Notification',
            'body'  => 'Hello from Moja Zgrada!',
        ];

        $extraData = $data['data'] ?? [];

        // -------------------------------
        // 2) Merge notification + data
        // -------------------------------
        $response = FcmPushService::sendToToken(
            $token,
            $notification['title'] ?? 'No title',
            $notification['body'] ?? 'No body',
            $extraData
        );

        // -------------------------------
        // 3) Return full JSON result
        // -------------------------------
        return response()->json([
            'ok'       => true,
            'message'  => 'Test push sent successfully',
            'token'    => $token,
            'response' => $response
        ]);
    }
}
