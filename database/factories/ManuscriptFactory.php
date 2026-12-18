<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ManuscriptFactory extends Factory
{
    public function definition(): array { return ['user_id'=>\App\Models\User::factory(), 'title'=>fake()->sentence(), 'abstract'=>fake()->paragraph(), 'keywords'=>['research'], 'subject_area'=>'Research', 'status'=>\App\Enums\ManuscriptStatus::Draft]; }
}
