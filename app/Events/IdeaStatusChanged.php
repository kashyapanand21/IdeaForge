<?php

namespace App\Events;

use App\Models\Idea;
use Illuminate\Foundation\Events\Dispatchable;

class IdeaStatusChanged
{
    use Dispatchable;

    public function __construct(
        public Idea $idea,
        public string $oldStatus,
        public int $changedBy,
    ) {}
}
