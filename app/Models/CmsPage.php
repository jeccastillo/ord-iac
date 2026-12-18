<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CmsPage extends Model
{
    use HasFactory;
    public const PROTECTED_SLUGS = ['about-us','research-activities','article-submission','project-submission','vision-mission','our-team','research-playbook','journal-access','book-of-abstracts'];
    protected $guarded = ['id'];
    
}
