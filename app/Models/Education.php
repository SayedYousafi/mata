<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Education extends Model
{
    protected $table = 'education';

    protected $fillable = [
        'user_id',
        'school',
        'degree',
        'field_of_study',
        'start_date',
        'end_date', 
        'grade',
        'activities',
        'description',  
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
