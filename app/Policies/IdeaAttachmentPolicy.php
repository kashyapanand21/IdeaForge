<?php

namespace App\Policies;

use App\Models\Idea;
use App\Models\IdeaAttachment;
use App\Models\User;

class IdeaAttachmentPolicy
{
    public function create(User $user, Idea $idea): bool
    {
        if ($idea->user_id === $user->id) {
            return true;
        }

        if ($idea->isShared() && $idea->team !== null) {
            return $user->isMemberOf($idea->team);
        }

        return false;
    }

    public function delete(User $user, IdeaAttachment $attachment): bool
    {
        if ($attachment->user_id === $user->id) {
            return true;
        }

        return $attachment->idea->user_id === $user->id;
    }
}
