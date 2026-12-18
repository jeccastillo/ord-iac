<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReviewAssignment extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    protected function casts(): array { return ['due_at'=>'datetime','accepted_at'=>'datetime','completed_at'=>'datetime']; } public function submission() { return $this->morphTo(); } public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); } public function review() { return $this->hasOne(Review::class); }
}
