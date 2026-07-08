<?php

namespace App\Listeners;

use App\Events\TeamMemberJoined;
use App\Models\Activity;

class LogTeamMemberJoinedActivity
{
    public function handle(TeamMemberJoined $event): void
    {
        $teamMember = $event->teamMember;

        Activity::log($teamMember->team, $teamMember->user, 'team_member_joined', $teamMember, [
            'user_name' => $teamMember->user->name,
        ]);
    }
}
