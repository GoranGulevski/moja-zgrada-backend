<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserNotification;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $perPage = (int) $request->integer('per_page', 10);

        $items = UserNotification::with(['notification'])
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->paginate($perPage);

        // Нормализиран одговор
        $data = $items->through(function ($row) {
            return [
                'id'         => $row->id,
                'read_at'    => $row->read_at,
                'created_at' => $row->created_at,
                'title'      => $row->notification?->title,
                'body'       => $row->notification?->body,
                'type'       => $row->notification?->type ?? 'info',
            ];
        });

        return response()->json([
            'data'  => $data->items(),
            'meta'  => [
                'current_page' => $items->currentPage(),
                'last_page'    => $items->lastPage(),
                'per_page'     => $items->perPage(),
                'total'        => $items->total(),
            ],
            'links' => [
                'first' => $items->url(1),
                'last'  => $items->url($items->lastPage()),
                'prev'  => $items->previousPageUrl(),
                'next'  => $items->nextPageUrl(),
            ],
        ]);
    }

    public function unreadCount(Request $request)
    {
        $user = $request->user();

        $count = UserNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json(['count' => $count]);
    }

    public function markAll(Request $request)
    {
        $user = $request->user();

        UserNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function markOne(Request $request)
    {
        $user = $request->user();
        $id = (int) $request->integer('id');

        $row = UserNotification::where('user_id', $user->id)->where('id', $id)->first();
        if (!$row) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $row->update(['read_at' => now()]);
        return response()->json(['ok' => true]);
    }
}
