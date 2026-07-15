<?php

namespace Database\Factories;

use App\Models\Idea;
use App\Models\IdeaAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IdeaAttachment>
 */
class IdeaAttachmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'idea_id' => Idea::factory(),
            'user_id' => User::factory(),
            'original_filename' => fake()->word().'.pdf',
            'path' => 'idea-attachments/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(1000, 500000),
        ];
    }
}
