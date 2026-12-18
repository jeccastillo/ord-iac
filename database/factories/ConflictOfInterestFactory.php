<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ConflictOfInterestFactory extends Factory
{
    public function definition(): array { return ['user_id'=>\App\Models\User::factory(), 'declaration'=>fake()->sentence()]; }
}
