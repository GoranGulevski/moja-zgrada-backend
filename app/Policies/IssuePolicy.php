<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Issue;

class IssuePolicy
{
    public function update(User $user, Issue $issue)
    {
        return $user->id === $issue->created_by || $user->role === 'admin';
    }
}
