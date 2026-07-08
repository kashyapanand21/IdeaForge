<?php

namespace App\Listeners;

use App\Events\IdeaVoted;
use App\Models\Activity;

class LogIdeaVotedActivity
{
    public function handle(IdeaVoted $event): void
    {
        $vote = $event->vote;
        $idea = $vote->idea;

        if ($idea->team === null) {
            return;
        }

        Activity::log($idea->team, $vote->user, 'idea_voted', $vote, [
            'idea_title' => $idea->title,
            'direction' => $vote->isUpvote() ? 'up' : 'down',
        ]);
    }
}
