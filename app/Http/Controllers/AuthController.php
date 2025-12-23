<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Payment;
use App\Http\Resources\UserResource;

class AuthController extends Controller
{
    /**
     * 🧩 Регистрација на нов корисник
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:50',
            'email'        => 'required|string|email|max:50|unique:users',
            'password'     => 'required|string|min:6',
            'apartment_id' => 'nullable|exists:apartments,id',
        ]);

        // ✅ Креирај го новиот корисник
        $user = User::create([
            'name'         => $validated['name'],
            'email'        => $validated['email'],
            'password'     => Hash::make($validated['password']),
            'role'         => 'resident',
            'apartment_id' => $validated['apartment_id'] ?? null,
        ]);

        // ✅ Генерирај Sanctum токен
        $token = $user->createToken('auth_token')->plainTextToken;

        // 🧾 Креирај пример плаќања поврзани со овој корисник
        $payments = [
            [
                'user_id'     => $user->id,
                'amount'      => 2500,
                'description' => 'Месечни трошоци - септември',
                'status'      => 'Unpaid',
                'type'        => 'maintenance',
                'issued_at'   => now()->subDays(10),
            ],
            [
                'user_id'     => $user->id,
                'amount'      => 3000,
                'description' => 'Месечни трошоци - август',
                'status'      => 'Paid',
                'type'        => 'maintenance',
                'issued_at'   => now()->subDays(40),
            ],
        ];

        foreach ($payments as $data) {
            Payment::create($data);
        }

        return response()->json([
            'user'  => new UserResource($user),
            'token' => $token,
        ], 201);
    }

    /**
     * 🔐 Најава (Login)
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Невалидни податоци за најава.'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        // 🧾 Ако корисникот нема плаќања, креирај му тест плаќање
        if ($user->payments()->count() === 0) {
            Payment::create([
                'user_id'     => $user->id,
                'amount'      => 2000,
                'description' => 'Месечни трошоци - октомври',
                'status'      => 'Unpaid',
                'type'        => 'maintenance',
                'issued_at'   => now(),
            ]);
        }

        return response()->json([
            'user'  => new UserResource($user),
            'token' => $token,
        ]);
    }

    /**
     * 👤 Податоци за најавениот корисник
     */
    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    /**
     * 🚪 Одјава на тековниот корисник
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Одјавени сте успешно.']);
    }
}
