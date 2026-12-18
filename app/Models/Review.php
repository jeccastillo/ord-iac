<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    protected function casts(): array { return ['scores'=>'array']; } public function assignment() { return $this->belongsTo(ReviewAssignment::class, 'review_assignment_id'); }
}
