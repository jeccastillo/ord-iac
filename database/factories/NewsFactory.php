<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class NewsFactory extends Factory
{
    public function definition(): array { return ['title'=>fake()->sentence(), 'excerpt'=>fake()->sentence(), 'body'=>fake()->paragraph()]; }
}
