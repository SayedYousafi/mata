<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    protected $guarded = [];

    // City.php
    public function country()
    {
        return $this->belongsTo(Country::class);
    }

}
