<?php

namespace App\Services;

use App\Models\User;

class ProfileService
{
    public function update(User $user, array $data): User
    {
        $user->fill([
            'name'  => $data['name'],
            'phone' => $data['phone'] ?? null,
        ]);

        $user->save();

        return $user;
    }
}
