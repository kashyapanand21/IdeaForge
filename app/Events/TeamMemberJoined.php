<?php

namespace App\Events;

use App\Models\TeamMember;
use Illuminate\Foundation\Events\Dispatchable;

class TeamMemberJoined
{
    use Dispatchable;

    public function __construct(public TeamMember $teamMember) {}
}
