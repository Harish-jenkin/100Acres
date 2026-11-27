<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return $this->ok(['user' => new UserResource($request->user()->load('city'))]);
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $user->update($request->validated());

        return $this->ok(['user' => new UserResource($user->fresh()->load('city'))], 'Profile updated.');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $request->user()->update(['password' => Hash::make($request->password)]);

        return $this->ok(null, 'Password changed.');
    }

    public function revokeSessions(Request $request)
    {
        $request->user()->tokens()->delete();

        return $this->ok(null, 'All sessions revoked. Please log in again.');
    }
}
