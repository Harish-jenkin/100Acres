<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteVisit extends Model
{
    protected $fillable = [
        'property_id', 'user_id', 'visit_date', 'slot',
        'message', 'status', 'reason', 'decided_by',
    ];

    protected function casts(): array
    {
        return ['visit_date' => 'date'];
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
