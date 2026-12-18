<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ManuscriptAuthorFactory extends Factory
{
    public function definition(): array { return ['manuscript_id'=>\App\Models\Manuscript::factory(), 'name'=>fake()->name(), 'email'=>fake()->safeEmail()]; }
}
