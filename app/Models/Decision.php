<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Decision extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    protected function casts(): array { return ['revision_due_at'=>'date:Y-m-d']; }
    public function submission() { return $this->morphTo(); } public function user() { return $this->belongsTo(User::class); }
}

