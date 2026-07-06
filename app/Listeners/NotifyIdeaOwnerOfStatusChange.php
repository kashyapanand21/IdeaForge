<?php

namespace App\Listeners;

use App\Events\IdeaStatusChanged;
use App\Notifications\IdeaStatusChangedNotification;

// use App\Notifications\IdeaStatusChangedNotification;

class NotifyIdeaOwnerOfStatusChange
{
    public function handle(IdeaStatusChanged $event): void
    {
        if ($event->idea->user_id === $event->changedBy) {
            return;
        }

        $event->idea->user->notify(
            new IdeaStatusChangedNotification($event->idea, $event->oldStatus, $event->changedBy)
        );
    }
}
