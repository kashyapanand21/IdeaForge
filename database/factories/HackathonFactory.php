<?php

namespace Database\Factories;

use App\Models\Hackathon;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Hackathon>
 */
class HackathonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'idea_id' => null,
            'created_by' => User::factory(),
            'name' => fake()->company().' Hackathon',
            'organizer' => fake()->company(),
            'website' => fake()->url(),
            'theme' => fake()->sentence(),
            'mode' => fake()->randomElement(['online', 'offline']),
            'location' => fake()->city(),
            'team_size' => fake()->numberBetween(2, 6),
            'prize_pool' => '$'.fake()->numberBetween(1, 50).',000',
            'status' => 'interested',
            'registration_deadline' => now()->addWeeks(2),
            'starts_at' => now()->addWeeks(3),
            'ends_at' => now()->addWeeks(3)->addDays(2),
        ];
    }

    public function registered(): static
    {
        return $this->state(['status' => 'registered']);
    }

    public function building(): static
    {
        return $this->state(['status' => 'building']);
    }

    public function submitted(): static
    {
        return $this->state(['status' => 'submitted']);
    }
}
