<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PushController extends Controller
{
    public function subscribe(Request $request)
    {
        $request->validate([
            'endpoint' => 'required|string',
            'keys' => 'required|array'
        ]);

        return response()->json([
            'message' => 'Subscribed successfully',
            'endpoint' => $request->endpoint
        ]);
    }
}
