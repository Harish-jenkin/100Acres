<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pincode extends Model
{
    protected $fillable = ['locality_id', 'pincode'];

    public function locality()
    {
        return $this->belongsTo(Locality::class);
    }
}
