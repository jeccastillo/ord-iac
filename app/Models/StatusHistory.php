<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StatusHistory extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    protected $table = 'status_history'; public function submission() { return $this->morphTo(); } public function user() { return $this->belongsTo(User::class); }
}
