<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Manuscript extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    protected function casts(): array { return ['article_type' => \App\Enums\ArticleType::class, 'status' => \App\Enums\ManuscriptStatus::class, 'keywords' => 'array', 'submitted_at' => 'datetime', 'published_at' => 'datetime']; } public function user() { return $this->belongsTo(User::class); } public function issue() { return $this->belongsTo(Issue::class); } public function authors() { return $this->hasMany(ManuscriptAuthor::class); } public function files() { return $this->morphMany(File::class, 'submission'); } public function comments() { return $this->morphMany(Comment::class, 'submission'); } public function assignments() { return $this->morphMany(ReviewAssignment::class, 'submission'); } public function statusHistory() { return $this->morphMany(StatusHistory::class, 'submission'); } public function decisions() { return $this->morphMany(Decision::class, 'submission'); }
}

