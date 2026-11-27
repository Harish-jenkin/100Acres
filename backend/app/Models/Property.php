<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'public_ref',
        'user_id',
        'property_category_id',
        'city_id',
        'district_id',
        'locality_id',
        'transaction_type',
        'listing_type',
        'title',
        'slug',
        'description',
        'project_name',
        'pincode',
        'lat',
        'lng',
        'address',
        'bhk', 'bedrooms', 'bathrooms', 'balconies',
        'area_value', 'area_unit', 'plot_area_value',
        'floor_no', 'total_floors',
        'furnishing', 'age_band', 'facing', 'ownership_type',
        'covered_parking', 'open_parking',
        'cabins', 'washrooms', 'power_backup_kva',
        'boundary_wall', 'gated', 'meals_included', 'sharing_type', 'gender_restriction',
        'construction_status',
        'price', 'rent_period', 'price_negotiable', 'security_deposit',
        'maintenance_charges', 'booking_amount',
        'status', 'rejection_reason', 'reason_code',
        'is_featured', 'is_verified', 'published_at', 'views_count', 'expires_at',
        'contact_name', 'contact_mobile', 'contact_alt_mobile', 'contact_email',
        'best_time_to_call', 'hide_contact',
    ];

    protected function casts(): array
    {
        return [
            'price_negotiable' => 'boolean',
            'boundary_wall' => 'boolean',
            'gated' => 'boolean',
            'meals_included' => 'boolean',
            'is_featured' => 'boolean',
            'is_verified' => 'boolean',
            'hide_contact' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'date',
            'area_value' => 'decimal:2',
            'plot_area_value' => 'decimal:2',
            'price' => 'decimal:2',
            'security_deposit' => 'decimal:2',
            'maintenance_charges' => 'decimal:2',
            'booking_amount' => 'decimal:2',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
        ];
    }

    // ---- Scopes ----

    public function scopePublic($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeForIntent($query, string $intent)
    {
        return match ($intent) {
            'buy' => $query->where('transaction_type', 'sell')
                ->whereHas('category', fn ($q) => $q->where('slug', '!=', 'pg-coliving')),
            'rent' => $query->where('transaction_type', 'rent')
                ->whereHas('category.group', fn ($q) => $q->whereIn('slug', ['residential', 'rental'])),
            'pg' => $query->where('transaction_type', 'pg'),
            'commercial' => $query->whereHas('category.group', fn ($q) => $q->where('slug', 'commercial')),
            default => $query,
        };
    }

    // ---- Relationships ----

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(PropertyCategory::class, 'property_category_id');
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function locality()
    {
        return $this->belongsTo(Locality::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function media()
    {
        return $this->hasMany(PropertyMedia::class)->orderBy('sort_order');
    }

    public function coverMedia()
    {
        return $this->hasOne(PropertyMedia::class)->orderByDesc('is_cover')->orderBy('sort_order');
    }

    public function amenities()
    {
        return $this->belongsToMany(Amenity::class, 'property_amenity_values');
    }

    public function enquiries()
    {
        return $this->hasMany(Enquiry::class);
    }

    public function siteVisits()
    {
        return $this->hasMany(SiteVisit::class);
    }

    public function savedBy()
    {
        return $this->hasMany(SavedProperty::class);
    }

    public function moderationLogs()
    {
        return $this->hasMany(ModerationLog::class);
    }

    public function views()
    {
        return $this->hasMany(PropertyView::class);
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }
}
