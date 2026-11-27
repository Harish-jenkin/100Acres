<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyView extends Model
{
    protected $fillable = ['property_id', 'session_hash', 'viewed_on'];

    protected function casts(): array
    {
        return ['viewed_on' => 'date'];
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }
}
