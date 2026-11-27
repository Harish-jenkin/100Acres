<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyCategory extends Model
{
    protected $fillable = [
        'property_group_id', 'name', 'slug', 'icon',
        'spec_field_config', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'spec_field_config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function group()
    {
        return $this->belongsTo(PropertyGroup::class, 'property_group_id');
    }

    public function properties()
    {
        return $this->hasMany(Property::class, 'property_category_id');
    }
}
