<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $q = User::query()->with('city');

        if ($request->filled('role')) {
            $q->where('role', $request->role);
        }
        if ($request->filled('q')) {
            $term = $request->q;
            $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('mobile', 'like', "%{$term}%"));
        }

        return $this->paginated($q->latest()->paginate(min($request->input('per_page', 20), 50)), \App\Http\Resources\UserResource::class);
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'role' => ['sometimes', 'in:admin,owner,agent,buyer'],
            'is_active' => ['sometimes', 'boolean'],
            'mobile_verified' => ['sometimes', 'boolean'],
        ]);

        $data = $request->only(['role', 'is_active']);
        if ($request->has('mobile_verified')) {
            $data['mobile_verified_at'] = $request->mobile_verified ? now() : null;
        }

        $user->update($data);

        return $this->ok(['user' => new \App\Http\Resources\UserResource($user)], 'User updated.');
    }
}
