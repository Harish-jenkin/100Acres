<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    protected $fillable = ['state_id', 'name', 'slug', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function localities()
    {
        return $this->hasMany(Locality::class);
    }

    public function cities()
    {
        return $this->hasMany(City::class, 'state_id', 'state_id')
            ->where('slug', $this->slug);
    }
}
