<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyMedia extends Model
{
    protected $fillable = [
        'property_id', 'uploaded_by', 'type', 'disk_path', 'original_name', 'mime',
        'size_kb', 'width', 'height', 'sort_order', 'is_cover', 'alt_text',
    ];

    protected function casts(): array
    {
        return ['is_cover' => 'boolean'];
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }
}
