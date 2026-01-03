<?php

namespace App\Auth\Providers;

interface SmsProviderInterface
{
    public function sendOtp(string $phone, string $otp): bool;
}