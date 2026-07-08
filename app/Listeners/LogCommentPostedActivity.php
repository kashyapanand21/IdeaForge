<?php

namespace App\Listeners;

use App\Events\CommentPosted;
use App\Models\Activity;
use Illuminate\Support\Str;

class LogCommentPostedActivity
{
    public function handle(CommentPosted $event): void
    {
        $comment = $event->comment;
        $idea = $comment->idea;

        if ($idea->team === null) {
            return;
        }

        Activity::log($idea->team, $comment->user, 'comment_posted', $comment, [
            'idea_title' => $idea->title,
            'is_reply' => $comment->isReply(),
            'comment_excerpt' => Str::limit($comment->body, 100),
        ]);
    }
}
