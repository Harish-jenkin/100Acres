<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\EmailDeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, EmailDeliveryService $emailDeliveryService)
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['role'] = $data['role'];

        $user = User::create($data);

        // Send real verification email (signed URL, 24h expiry)
        $verificationUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'verification.verify', now()->addHours(24), ['id' => $user->id, 'hash' => sha1($user->email)]
        );
        $emailDelivery = $emailDeliveryService->deliver(
            $user,
            new \App\Notifications\VerifyEmailNotification($verificationUrl)
        );

        $token = $user->createToken('spa')->plainTextToken;

        return $this->created(
            [
                'user' => new UserResource($user),
                'token' => $token,
                'verification_required' => true,
                'email' => $user->email,
                'email_delivery_id' => $emailDelivery->id,
            ],
            $emailDelivery->status === 'sent'
                ? "Registration successful. Verification email sent to {$user->email}."
                : "Registration successful, but the verification email could not be sent to {$user->email}."
        );
    }

    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->error('Invalid credentials.', 422, ['email' => ['Invalid email or password.']]);
        }

        if (! $user->is_active) {
            return $this->error('Your account has been deactivated. Contact support.', 403);
        }

        $token = $user->createToken('spa')->plainTextToken;

        return $this->ok(
            ['user' => new UserResource($user), 'token' => $token],
            'Login successful.'
        );
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->ok(null, 'Logged out.');
    }

    public function me(Request $request)
    {
        return $this->ok(['user' => new UserResource($request->user()->load('city'))]);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        // Always same response (no user enumeration)
        return $this->ok(null, 'If that email exists, a reset link has been sent.');
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return $this->ok(null, 'Password reset successful. You can now log in.');
        }

        return $this->error(__($status), 422);
    }

    /** GET /auth/verify-email/{id}/{hash} — real signed email verification. */
    public function verifyEmail(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->email), $hash)) {
            return $this->error('Invalid verification link.', 403);
        }

        if (! $user->email_verified_at) {
            $user->markEmailAsVerified();
        }

        // Redirect to the SPA with a success flag
        return redirect()->to('/login?verified=1');
    }

    /** POST /auth/resend-verification (authed). */
    public function resendVerification(Request $request, EmailDeliveryService $emailDeliveryService)
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return $this->ok(null, 'Email already verified.');
        }

        $verificationUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'verification.verify', now()->addHours(24), ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $emailDelivery = $emailDeliveryService->deliver(
            $user,
            new \App\Notifications\VerifyEmailNotification($verificationUrl)
        );

        return $this->ok(
            ['email' => $user->email, 'email_delivery_id' => $emailDelivery->id],
            $emailDelivery->status === 'sent'
                ? "Verification email sent to {$user->email}."
                : "Verification email could not be sent to {$user->email}."
        );
    }

    // ---- Mobile OTP (Phase 2 adapter, log provider by default) ----

    /** POST /auth/mobile/send-otp */
    public function sendMobileOtp(Request $request, \App\Services\OtpService $otpService)
    {
        $request->validate(['mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/']]);

        $user = $request->user();
        abort_unless($user->mobile === $request->mobile, 422, 'This mobile number is not registered to your account.');

        $otp = $otpService->generate();
        $otpService->store($request->mobile, $otp);
        $otpService->send($request->mobile, $otp);

        return $this->ok(null, 'OTP sent to your mobile. (Dev mode: check backend log)');
    }

    /** POST /auth/mobile/verify */
    public function verifyMobileOtp(Request $request, \App\Services\OtpService $otpService)
    {
        $request->validate(['mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'], 'otp' => ['required', 'digits:6']]);

        if (! $otpService->verify($request->mobile, $request->otp)) {
            return $this->error('Invalid or expired OTP.', 422, ['otp' => ['Invalid or expired OTP.']]);
        }

        $request->user()->forceFill(['mobile_verified_at' => now()])->save();

        return $this->ok(['mobile_verified' => true], 'Mobile verified successfully.');
    }

    /** GET /auth/posting-eligibility — frontend wizard gate. */
    public function postingEligibility(Request $request)
    {
        $user = $request->user();

        return $this->ok([
            'can_post' => $user->email_verified_at !== null,
            'email_verified' => $user->email_verified_at !== null,
            'mobile_verified' => $user->mobile_verified_at !== null,
            'message' => $user->email_verified_at === null
                ? 'Verify your email before posting a property.'
                : null,
        ]);
    }
}
