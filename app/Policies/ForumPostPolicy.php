<?php

namespace App\Policies;

use App\Models\ForumPost;
use App\Models\User;

class ForumPostPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, ForumPost $post): bool { return true; }

    public function create(User $user): bool
    {
        return $user !== null; // било кој најавен
    }

    public function update(User $user, ForumPost $post): bool
    {
        return $user->id === $post->user_id || $user->hasRole('admin');
    }

    public function delete(User $user, ForumPost $post): bool
    {
        return $user->id === $post->user_id || $user->hasRole('admin');
    }

    // Custom
    public function createComment(User $user, ForumPost $post): bool
    {
        return $user !== null && $post->status === 'open';
    }
}
