<?php

namespace App\Policies;

use App\Models\ForumComment;
use App\Models\User;

class ForumCommentPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, ForumComment $comment): bool { return true; }

    public function create(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasPermissionTo('create forum comments');
    }

    public function update(User $user, ForumComment $comment): bool
    {
        return $user->id === $comment->user_id || $user->hasRole('admin');
    }

    public function delete(User $user, ForumComment $comment): bool
    {
        return $user->id === $comment->user_id || $user->hasRole('admin');
    }
}
