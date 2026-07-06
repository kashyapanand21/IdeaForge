<?php

namespace Database\Factories;

use App\Models\Hackathon;
use App\Models\HackathonMilestone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HackathonMilestone>
 */
class HackathonMilestoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'hackathon_id' => Hackathon::factory(),
            'assigned_to' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(),
            'status' => 'pending',
            'due_date' => now()->addWeek(),
            'completed_at' => null,
        ];
    }

    public function inProgress(): static
    {
        return $this->state(['status' => 'in_progress']);
    }

    public function done(): static
    {
        return $this->state([
            'status' => 'done',
            'completed_at' => now(),
        ]);
    }
}
