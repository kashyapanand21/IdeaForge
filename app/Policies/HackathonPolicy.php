<?php

namespace App\Policies;

use App\Models\Hackathon;
use App\Models\Team;
use App\Models\User;

class HackathonPolicy
{
    public function create(User $user, Team $team): bool
    {
        // Any team member can track a hackathon they're interested in —
        // this isn't a privileged action, it's just personal/team tracking.
        return $user->isMemberOf($team);
    }

    public function view(User $user, Hackathon $hackathon): bool
    {
        return $user->isMemberOf($hackathon->team);
    }

    public function update(User $user, Hackathon $hackathon): bool
    {
        // Creator can always edit their own entry; team admins/owners
        // can also edit, same escalation pattern as Idea::changeStatus.
        if ($hackathon->created_by === $user->id) {
            return true;
        }

        return $user->canManage($hackathon->team);
    }

    public function delete(User $user, Hackathon $hackathon): bool
    {
        // Same rule as update — no separate "only creator can delete" rule,
        // since a team admin cleaning up stale entries is a normal use case.
        if ($hackathon->created_by === $user->id) {
            return true;
        }

        return $user->canManage($hackathon->team);
    }
}
