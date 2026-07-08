<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'type' => 'idea_status_changed',
            'subject_type' => null,
            'subject_id' => null,
            'data' => ['message' => fake()->sentence()],
            'created_at' => now(),
        ];
    }
}
