<?php

namespace App\Auth\Providers;

use AfricasTalking\SDK\AfricasTalking;
use Illuminate\Support\Facades\Log;

class AfricaTalkingProvider implements SmsProviderInterface
{
    private $sms;

    public function __construct()
    {
        $username = config('services.africastalking.username');
        $apiKey = config('services.africastalking.api_key');

        $at = new AfricasTalking($username, $apiKey);
        $this->sms = $at->sms();
    }

    public function sendOtp(string $phone, string $otp): bool
    {
        try {
            $message = "Votre code Senship est: {$otp}. Valide pendant 10 minutes.";
            
            $result = $this->sms->send([
                'to' => $phone,
                'message' => $message,
                'from' => config('services.africastalking.from')
            ]);

            Log::info('SMS sent', [
                'phone' => $phone,
                'result' => $result
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('SMS failed', [
                'phone' => $phone,
                'error' => $e->getMessage()
            ]);

            return false;
        }
    }
}