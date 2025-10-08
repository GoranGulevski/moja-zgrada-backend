<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pool;
use App\Models\PoolOption;
use App\Models\PoolResponse;
use App\Http\Resources\PoolResource;

class PoolController extends Controller
{
    // 📌 Листа на гласања (само основни податоци + опции)
    public function index()
    {
        $pools = Pool::select('id','title','status','user_id','created_at')
            ->with('options:id,pool_id,text')
            ->latest()
            ->paginate(10);

        return PoolResource::collection($pools);
    }

    // 📌 Детали за едно гласање
    public function show($id)
    {
        $pool = Pool::with([
            'user:id,name',
            'options.responses.user:id,name'
        ])->findOrFail($id);

        return new PoolResource($pool);
    }

    // 📌 Креирање ново гласање
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'options'     => 'required|array|min:2',
            'options.*'   => 'required|string|max:255'
        ]);

        $pool = Pool::create([
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'status'      => 'open',
            'user_id'     => $request->user()->id
        ]);

        foreach ($data['options'] as $opt) {
            PoolOption::create([
                'pool_id' => $pool->id,
                'text'    => $opt
            ]);
        }

        return new PoolResource($pool->load('options'));
    }

    // 📌 Гласање
    public function vote($id, Request $request)
    {
        $pool = Pool::with('options')->findOrFail($id);

        if ($pool->status !== 'open') {
            return response()->json(['message' => 'Гласањето е затворено'], 400);
        }

        $request->validate([
            'option_id' => 'required|exists:pool_options,id'
        ]);

        // ✅ проверка дали избраната опција е од ова гласање
        if (!$pool->options->pluck('id')->contains($request->option_id)) {
            return response()->json(['message' => 'Невалидна опција за ова гласање'], 422);
        }

        $response = PoolResponse::updateOrCreate(
            ['pool_id' => $pool->id, 'user_id' => $request->user()->id],
            ['option_id' => $request->option_id]
        );

        return response()->json([
            'success'  => true,
            'response' => $response
        ]);
    }

    // 📌 Затворање на гласање (само админ)
    public function close($id, Request $request)
    {
        $pool = Pool::findOrFail($id);

        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Неовластен пристап'], 403);
        }

        $pool->update(['status' => 'closed']);

        return new PoolResource($pool->load('options.responses'));
    }
}
