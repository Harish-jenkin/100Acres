<?php

namespace App\Services;

/**
 * Mobile OTP provider adapter (Phase 2 ready).
 * Configure via .env: OTP_PROVIDER=log|msg91|textlocal, OTP_* credentials.
 * The "log" provider writes the OTP to the log file for local testing.
 */
class OtpService
{
    public function send(string $mobile, string $otp): bool
    {
        $provider = config('services.otp.provider', 'log');

        return match ($provider) {
            'log' => $this->logProvider($mobile, $otp),
            'msg91' => $this->msg91Provider($mobile, $otp),
            default => $this->logProvider($mobile, $otp),
        };
    }

    public function generate(): string
    {
        return (string) random_int(100000, 999999);
    }

    public function store(string $mobile, string $otp): void
    {
        cache()->put("otp:{$mobile}", hash('sha256', $otp), now()->addMinutes(10));
    }

    public function verify(string $mobile, string $otp): bool
    {
        $key = "otp:{$mobile}";
        $expected = cache()->get($key);
        if (! $expected || ! hash_equals($expected, hash('sha256', $otp))) {
            return false;
        }
        cache()->forget($key);

        return true;
    }

    private function logProvider(string $mobile, string $otp): bool
    {
        logger()->info("[OTP] mobile={$mobile} code={$otp}");

        return true;
    }

    private function msg91Provider(string $mobile, string $otp): bool
    {
        // Phase 2: implement Msg91 HTTP API call using config('services.otp.msg91_key')
        logger()->info("[OTP:msg91 stub] mobile={$mobile}");

        return true;
    }
}
