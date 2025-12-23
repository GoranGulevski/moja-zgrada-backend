<?php

namespace App\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmPushService
{
    /**
     * Load project_id from service-account.json
     */
    private static function getProjectId(): ?string
    {
        $jsonPath = storage_path('app/firebase/service-account.json');

        if (!file_exists($jsonPath)) {
            Log::error("🔥 FCM ERROR: service-account.json NOT FOUND at: {$jsonPath}");
            return null;
        }

        $json = json_decode(file_get_contents($jsonPath), true);

        return $json['project_id'] ?? config('services.fcm.project_id');
    }

    /**
     * Generate Google OAuth Access Token (FCM v1)
     */
    private static function generateAccessToken(): ?string
    {
        $serviceAccountPath = storage_path('app/firebase/service-account.json');

        if (!file_exists($serviceAccountPath)) {
            Log::error("🔥 FCM ERROR: service-account.json missing at: {$serviceAccountPath}");
            return null;
        }

        try {
            $credentials = new ServiceAccountCredentials(
                ['https://www.googleapis.com/auth/firebase.messaging'],
                $serviceAccountPath
            );

            $tokenData = $credentials->fetchAuthToken();

            return $tokenData['access_token'] ?? null;

        } catch (\Throwable $e) {
            Log::error("🔥 FCM TOKEN ERROR: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Convert ALL data values → STRING (FCM v1 requirement!)
     */
    private static function normalizeData(array $data): array
    {
        $normalized = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $normalized[$key] = json_encode($value);
            } elseif (is_bool($value)) {
                $normalized[$key] = $value ? 'true' : 'false';
            } elseif ($value === null) {
                $normalized[$key] = '';
            } else {
                $normalized[$key] = (string)$value;
            }
        }

        return $normalized;
    }

    /**
     * Send push notification to a single FCM token (FCM v1 API)
     */
    public static function sendToToken(string $token, string $title, string $body, array $data = []): array
    {
        $projectId = self::getProjectId();

        if (!$projectId) {
            return [
                'ok' => false,
                'error' => 'Missing project_id in service-account.json or config/services.php'
            ];
        }

        $accessToken = self::generateAccessToken();

        if (!$accessToken) {
            return [
                'ok' => false,
                'error' => 'Unable to generate Firebase Access Token'
            ];
        }

        // Normalize data
        $safeData = self::normalizeData($data);

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        /**
         * ⭐⭐⭐ CRITICAL ANDROID FIX ⭐⭐⭐
         * - "route" MUST be inside BOTH:
         *      ✔ data[]
         *      ✔ android.notification[]
         *   otherwise Android system UI will DROP the extras on notification tap!
         */
        $payload = [
            "message" => [
                "token" => $token,
        
                // 👇 ОВА ПРИКАЗУВА POPUP
                "notification" => [
                    "title" => $title,
                    "body"  => $body,
                ],
        
                // 👇 ОВА Е ДЛИНК ДATA
                "data" => $safeData,
        
                "android" => [
                    "priority" => "high",
                    "notification" => [
                        "click_action" => "OPEN_PUSH_ROUTE",
                        "channel_id" => "mz_default_channel"
                    ]
                ]
            ]
        ];
        
        

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->post($url, $payload);

        if ($response->failed()) {
            Log::error("🔥 FCM SEND FAILED", [
                'url' => $url,
                'payload' => $payload,
                'response' => $response->body(),
            ]);
        }

        return [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'response' => $response->json() ?? $response->body(),
        ];
    }

    /**
     * Send push to all user devices
     */
    public static function sendToUser(int $userId, string $title, string $body, array $data = []): void
    {
        $tokens = \App\Models\DeviceToken::where('user_id', $userId)->pluck('token')->toArray();

        foreach ($tokens as $token) {
            self::sendToToken($token, $title, $body, $data);
        }
    }

    /**
     * Send push to multiple tokens
     */
    public static function sendToMany(array $tokens, string $title, string $body, array $data = []): array
    {
        $results = [];

        foreach ($tokens as $token) {
            $results[$token] = self::sendToToken($token, $title, $body, $data);
        }

        return $results;
    }
}
