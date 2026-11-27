<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function store(Request $request, Property $property)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:50'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $property->reports()->create([
            ...$data,
            'user_id' => $request->user()?->id,
        ]);

        return $this->created(null, 'Thank you. Our team will review this listing.');
    }
}
