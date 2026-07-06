<?php

namespace App\Policies;

use App\Models\Hackathon;
use App\Models\HackathonMilestone;
use App\Models\User;

class HackathonMilestonePolicy
{
    public function create(User $user, Hackathon $hackathon): bool
    {
        // Milestone creation follows the parent hackathon's management rule,
        // not a separate one — a milestone doesn't have its own "owner" concept
        // until it's assigned.
        if ($hackathon->created_by === $user->id) {
            return true;
        }

        return $user->canManage($hackathon->team);
    }

    public function update(User $user, HackathonMilestone $milestone): bool
    {
        return $this->canManageParentHackathon($user, $milestone);
    }

    public function delete(User $user, HackathonMilestone $milestone): bool
    {
        return $this->canManageParentHackathon($user, $milestone);
    }

    public function markDone(User $user, HackathonMilestone $milestone): bool
    {
        if ($milestone->isOwnedBy($user->id)) {
            return true;
        }

        return $this->canManageParentHackathon($user, $milestone);
    }

    private function canManageParentHackathon(User $user, HackathonMilestone $milestone): bool
    {
        $hackathon = $milestone->hackathon;

        if ($hackathon->created_by === $user->id) {
            return true;
        }

        return $user->canManage($hackathon->team);
    }
}
