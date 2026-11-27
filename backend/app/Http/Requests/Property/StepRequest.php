<?php

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Per-step validation for the 10-step wizard.
 * Fields not relevant to the current step are ignored.
 */
class StepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $step = (int) $this->route('step');
        $nullable = ['nullable'];

        return match ($step) {
            1 => [
                'transaction_type' => ['required', 'in:sell,rent,pg'],
            ],
            2 => [
                'property_category_id' => ['required', 'integer', 'exists:property_categories,id'],
            ],
            3 => [
                'state_id' => ['required', 'integer', 'exists:states,id'],
                'district_id' => ['required', 'integer', 'exists:districts,id'],
                'city_id' => ['nullable', 'integer', 'exists:cities,id'],
                'locality_id' => ['required', 'integer', 'exists:localities,id'],
                'project_name' => [...$nullable, 'string', 'max:150'],
                'pincode' => [...$nullable, 'digits:6'],
                'address' => [...$nullable, 'string', 'max:255'],
                'lat' => [...$nullable, 'numeric', 'between:-90,90'],
                'lng' => [...$nullable, 'numeric', 'between:-180,180'],
            ],
            4 => $this->specRules($nullable),
            5 => [
                'price' => ['required', 'numeric', 'min:1000', 'max:99999999999'],
                'rent_period' => [...$nullable, Rule::requiredIf($this->input('transaction_type') === 'rent'), 'in:monthly,quarterly,yearly'],
                'price_negotiable' => ['sometimes', 'boolean'],
                'security_deposit' => [...$nullable, 'numeric', 'min:0'],
                'maintenance_charges' => [...$nullable, 'numeric', 'min:0'],
                'booking_amount' => [...$nullable, 'numeric', 'min:0'],
            ],
            6 => [
                'media_ids' => [...$nullable, 'array', 'max:15'],
                'media_ids.*' => ['integer'],
                'remove_media_ids' => [...$nullable, 'array'],
                'remove_media_ids.*' => ['integer'],
            ],
            7 => [
                'amenity_ids' => [...$nullable, 'array'],
                'amenity_ids.*' => ['integer', 'exists:amenities,id'],
            ],
            8 => [
                'description' => ['required', 'string', 'min:30', 'max:4000'],
            ],
            9 => [
                'contact_name' => ['required', 'string', 'max:120'],
                'contact_mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
                'contact_alt_mobile' => [...$nullable, 'regex:/^[6-9][0-9]{9}$/'],
                'contact_email' => [...$nullable, 'email'],
                'best_time_to_call' => [...$nullable, 'string', 'max:80'],
                'hide_contact' => ['sometimes', 'boolean'],
            ],
            10 => [], // preview-only
            default => [],
        };
    }

    private function specRules(array $nullable): array
    {
        return [
            'bhk' => [...$nullable, 'integer', 'between:1,10'],
            'bedrooms' => [...$nullable, 'integer', 'between:0,20'],
            'bathrooms' => [...$nullable, 'integer', 'between:0,20'],
            'balconies' => [...$nullable, 'integer', 'between:0,10'],
            'area_value' => [...$nullable, 'numeric', 'min:1'],
            'area_unit' => [...$nullable, 'in:sqft,sqyd,acre'],
            'plot_area_value' => [...$nullable, 'numeric', 'min:1'],
            'floor_no' => [...$nullable, 'integer', 'between:0,100'],
            'total_floors' => [...$nullable, 'integer', 'between:0,100'],
            'furnishing' => [...$nullable, 'in:unfurnished,semi_furnished,fully_furnished'],
            'age_band' => [...$nullable, 'in:new,0_1,1_5,5_10,10_plus'],
            'facing' => [...$nullable, 'in:north,south,east,west,north_east,north_west,south_east,south_west'],
            'ownership_type' => [...$nullable, 'in:freehold,leasehold,cooperative_society,power_of_attorney'],
            'covered_parking' => [...$nullable, 'integer', 'between:0,20'],
            'open_parking' => [...$nullable, 'integer', 'between:0,20'],
            'cabins' => [...$nullable, 'integer', 'between:0,500'],
            'washrooms' => [...$nullable, 'integer', 'between:0,50'],
            'power_backup_kva' => [...$nullable, 'integer', 'between:0,2000'],
            'boundary_wall' => [...$nullable, 'boolean'],
            'gated' => [...$nullable, 'boolean'],
            'meals_included' => [...$nullable, 'boolean'],
            'sharing_type' => [...$nullable, 'in:single,double,triple,multi'],
            'gender_restriction' => [...$nullable, 'in:male,female,any'],
            'construction_status' => [...$nullable, 'in:new,resale,under_construction'],
        ];
    }
}
