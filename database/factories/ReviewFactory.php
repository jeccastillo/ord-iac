<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    public function definition(): array { return ['review_assignment_id'=>\App\Models\ReviewAssignment::factory(), 'scores'=>['quality'=>4], 'comments_to_authors'=>fake()->sentence(), 'recommendation'=>'accept']; }
}
