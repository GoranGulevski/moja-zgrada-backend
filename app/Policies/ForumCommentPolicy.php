<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ForumComment;

class ForumCommentPolicy
{
    public function update(User $user, ForumComment $comment)
    {
        return $user->id === $comment->user_id || $user->role === 'admin';
    }

    public function delete(User $user, ForumComment $comment)
    {
        return $user->id === $comment->user_id || $user->role === 'admin';
    }
}
