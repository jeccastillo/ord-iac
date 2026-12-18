<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManuscriptAuthor extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    public function manuscript() { return $this->belongsTo(Manuscript::class); }
}
