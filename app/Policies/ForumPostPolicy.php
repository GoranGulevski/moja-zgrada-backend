<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ForumPost;

class ForumPostPolicy
{
    // Само авторот или админ може да уреди
    public function update(User $user, ForumPost $post)
    {
        return $user->id === $post->user_id || $user->role === 'admin';
    }

    // Само авторот или админ може да избрише
    public function delete(User $user, ForumPost $post)
    {
        return $user->id === $post->user_id || $user->role === 'admin';
    }
}
