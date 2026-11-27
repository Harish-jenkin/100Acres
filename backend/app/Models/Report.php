<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = [
        'property_id', 'user_id', 'reason', 'details', 'status', 'admin_id',
    ];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }
}
