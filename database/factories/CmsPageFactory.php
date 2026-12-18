<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CmsPageFactory extends Factory
{
    public function definition(): array { return ['title'=>fake()->sentence(), 'slug'=>fake()->unique()->slug(), 'body'=>fake()->paragraph()]; }
}
