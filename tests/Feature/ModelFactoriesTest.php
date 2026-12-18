<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelFactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_and_relations(): void
    {
        $models = ['Role','ExpertiseTag','ConflictOfInterest','Volume','Issue','Manuscript','ManuscriptAuthor','File','Comment','ReviewAssignment','Review','Decision','StatusHistory','ActivityLog','EmailTemplate','CmsPage','News'];
        foreach ($models as $model) {
            $class = 'App\\Models\\'.$model;
            $this->assertTrue($class::factory()->create()->exists, $model);
        }
        $user = \App\Models\User::factory()->create();
        $role = \App\Models\Role::factory()->create();
        $user->roles()->attach($role);
        $this->assertTrue($role->users()->whereKey($user->id)->exists());
        $file = \App\Models\File::factory()->create();
        $this->assertInstanceOf(\App\Models\Manuscript::class, $file->submission);
        $review = \App\Models\Review::factory()->create();
        $this->assertNotNull($review->assignment->review);
    }
}
