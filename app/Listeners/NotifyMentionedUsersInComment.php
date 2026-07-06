<?php

namespace App\Listeners;

use App\Events\CommentPosted;
use App\Notifications\MentionedInCommentNotification;

class NotifyMentionedUsersInComment
{
    public function handle(CommentPosted $event): void
    {
        $idea = $event->comment->idea;

        if (! $idea->isShared() || $idea->team === null) {
            return;
        }

        $usernames = $this->extractMentions($event->comment->body);

        if (empty($usernames)) {
            return;
        }

        $mentionedUsers = $idea->team->members
            ->whereIn('username', $usernames)
            ->where('id', '!=', $event->comment->user_id);

        foreach ($mentionedUsers as $user) {
            $user->notify(new MentionedInCommentNotification($event->comment));
        }
    }

    /** @return list<string> */
    protected function extractMentions(string $body): array
    {
        preg_match_all('/@([\w.]+)/', $body, $matches);

        return array_values(array_unique($matches[1]));
    }
}
