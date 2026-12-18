<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class IssueFactory extends Factory
{
    public function definition(): array { return ['volume_id'=>\App\Models\Volume::factory(), 'number'=>1, 'year'=>2026]; }
}
