<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConflictOfInterest extends Model
{
    use HasFactory;
    protected $table = 'conflicts_of_interest';
    protected $guarded = ['id'];
    public function user() { return $this->belongsTo(User::class); }
}

