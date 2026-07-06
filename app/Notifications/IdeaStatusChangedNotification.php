<?php

namespace App\Notifications;

use App\Models\Idea;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IdeaStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Idea $idea,
        public readonly string $oldStatus,
        public readonly int $changedBy,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Status changed: {$this->idea->title}")
            ->line("Your idea \"{$this->idea->title}\" moved from {$this->oldStatus} to {$this->idea->status}.")
            ->action('View Idea', route('ideas.show', $this->idea));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'idea_id' => $this->idea->id,
            'old_status' => $this->oldStatus,
            'new_status' => $this->idea->status,
            'changed_by' => $this->changedBy,
        ];
    }
}
