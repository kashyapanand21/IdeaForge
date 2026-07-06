<?php

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MentionedInCommentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Comment $comment) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $idea = $this->comment->idea;

        return (new MailMessage)
            ->subject('You were mentioned in a comment')
            ->line("You were mentioned in a comment on \"{$idea->title}\".")
            ->action('View Comment', route('ideas.show', $idea->id));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'idea_id' => $this->comment->idea_id,
            'comment_id' => $this->comment->id,
            'mentioned_by' => $this->comment->user_id,
            'is_reply' => $this->comment->isReply(),
        ];
    }
}
