<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyGroup extends Model
{
    protected $fillable = ['name', 'slug'];

    public function categories()
    {
        return $this->hasMany(PropertyCategory::class);
    }
}
