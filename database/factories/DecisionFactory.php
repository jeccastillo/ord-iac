<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DecisionFactory extends Factory
{
    public function definition(): array { return ['submission_type'=>'manuscript', 'submission_id'=>\App\Models\Manuscript::factory(), 'user_id'=>\App\Models\User::factory(), 'decision'=>'accept']; }
}
