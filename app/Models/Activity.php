<?php

namespace App\Models;

use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $team_id
 * @property int $user_id
 * @property string $type
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed> $data
 * @property Carbon|null $created_at
 */
#[Fillable(['team_id', 'user_id', 'type', 'subject_type', 'subject_id', 'data', 'created_at'])]
class Activity extends Model
{
    public $timestamps = false;

    /** @use HasFactory<ActivityFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Team, Activity> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return BelongsTo<User, Activity> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, Activity> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** @param array<string, mixed> $data */
    public static function log(Team $team, User $user, string $type, ?Model $subject, array $data): self
    {
        Cache::forget("dashboard:team:{$team->id}:activity");
        return self::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'type' => $type,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'data' => $data,
            'created_at' => now(),
        ]);
    }
}
