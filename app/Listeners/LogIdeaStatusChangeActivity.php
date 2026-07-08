<?php

namespace App\Listeners;

use App\Events\IdeaStatusChanged;
use App\Models\Activity;
use App\Models\User;

class LogIdeaStatusChangeActivity
{
    public function handle(IdeaStatusChanged $event): void
    {
        $idea = $event->idea;

        // Private ideas have no team — nothing to log for a team feed
        if ($idea->team === null) {
            return;
        }

        $user = User::find($event->changedBy);

        if ($user === null) {
            return;
        }

        Activity::log($idea->team, $user, 'idea_status_changed', $idea, [
            'idea_title' => $idea->title,
            'old_status' => $event->oldStatus,
            'new_status' => $idea->status,
        ]);
    }
}
