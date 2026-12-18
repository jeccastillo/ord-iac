<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EmailTemplateFactory extends Factory
{
    public function definition(): array { return ['key'=>fake()->unique()->slug(), 'subject'=>fake()->sentence(), 'body'=>fake()->paragraph()]; }
}
