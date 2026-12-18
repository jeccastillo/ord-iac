<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class FileFactory extends Factory
{
    public function definition(): array { return ['submission_type'=>'manuscript', 'submission_id'=>\App\Models\Manuscript::factory(), 'uploaded_by'=>\App\Models\User::factory(), 'kind'=>'anonymized', 'version'=>1, 'path'=>fake()->uuid().'.pdf', 'original_name'=>'paper.pdf', 'mime_type'=>'application/pdf']; }
}
