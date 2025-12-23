<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Issue;
use App\Models\Apartment;

class IssuePolicy
{
    protected function sameBuilding(User $user, Issue $issue): bool
    {
        $userBuildingId = Apartment::where('id', $user->apartment_id)->value('building_id');
        $issueBuildingId = $issue->building_id
            ?? Apartment::where('id', $issue->apartment_id)->value('building_id');

        return $userBuildingId && $issueBuildingId && ($userBuildingId === $issueBuildingId);
    }

    protected function isAdminOrManager(User $user): bool
    {
        // прилагоди ако користиш Spatie roles/permissions
        return in_array($user->role ?? 'resident', ['admin', 'manager'], true);
    }

    public function view(User $user, Issue $issue): bool
    {
        return $this->sameBuilding($user, $issue) || $this->isAdminOrManager($user);
    }

    public function update(User $user, Issue $issue): bool
    {
        return ($user->id === $issue->user_id) || $this->sameBuilding($user, $issue) || $this->isAdminOrManager($user);
    }

    public function delete(User $user, Issue $issue): bool
    {
        return ($user->id === $issue->user_id) || $this->isAdminOrManager($user);
    }

    public function create(User $user): bool
    {
        return (bool) $user->id;
    }
}
