<?php

namespace App\Auth\Services;

use App\Auth\Providers\SmsProviderInterface;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuthService
{
    private $smsProvider;

    public function __construct(SmsProviderInterface $smsProvider)
    {
        $this->smsProvider = $smsProvider;
    }

    public function startAuth(string $phone): array
    {
        try {
            $otp = $this->generateOtp();
            
            Otp::createForPhone($phone, $otp);
            
            $sent = $this->smsProvider->sendOtp($phone, $otp);
            
            if (!$sent) {
                return [
                    'success' => false,
                    'message' => 'Échec de l\'envoi du SMS. Veuillez réessayer.',
                ];
            }

            Log::info('OTP sent', ['phone' => $phone]);

            return [
                'success' => true,
                'message' => 'Code OTP envoyé avec succès.',
            ];
        } catch (\Exception $e) {
            Log::error('Start auth failed', [
                'phone' => $phone,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Une erreur est survenue.',
            ];
        }
    }

    public function verifyOtp(string $phone, string $otpCode): array
    {
        try {
            $otp = Otp::where('phone', $phone)
                ->whereNull('verified_at')
                ->latest()
                ->first();

            if (!$otp) {
                return [
                    'success' => false,
                    'message' => 'Code OTP introuvable ou déjà utilisé.',
                ];
            }

            if ($otp->isExpired()) {
                return [
                    'success' => false,
                    'message' => 'Code OTP expiré.',
                ];
            }

            if ($otp->attempts >= 5) {
                return [
                    'success' => false,
                    'message' => 'Nombre maximum de tentatives atteint.',
                ];
            }

            $verified = $otp->verify($otpCode);

            if (!$verified) {
                return [
                    'success' => false,
                    'message' => 'Code OTP incorrect.',
                    'attempts_left' => 5 - $otp->attempts,
                ];
            }

            $user = User::where('phone', $phone)->first();
            $isNewUser = is_null($user);

            if ($isNewUser) {
                $user = User::create([
                    'phone' => $phone,
                ]);
            }

            Log::info('OTP verified', [
                'phone' => $phone,
                'is_new_user' => $isNewUser
            ]);

            return [
                'success' => true,
                'message' => 'Code OTP vérifié avec succès.',
                'is_new_user' => $isNewUser,
                'needs_pin' => !$user->hasPin(),
            ];
        } catch (\Exception $e) {
            Log::error('Verify OTP failed', [
                'phone' => $phone,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Une erreur est survenue.',
            ];
        }
    }

    public function createProfile(string $phone, string $firstName, string $lastName): array
    {
        try {
            $user = User::where('phone', $phone)->first();

            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'Utilisateur non trouvé.',
                ];
            }

            $user->update([
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);

            Log::info('Profile created', ['phone' => $phone]);

            return [
                'success' => true,
                'message' => 'Profil créé avec succès.',
            ];
        } catch (\Exception $e) {
            Log::error('Create profile failed', [
                'phone' => $phone,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Une erreur est survenue.',
            ];
        }
    }

    public function createPin(string $phone, string $pin): array
    {
        try {
            $user = User::where('phone', $phone)->first();

            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'Utilisateur non trouvé.',
                ];
            }

            if ($user->hasPin()) {
                return [
                    'success' => false,
                    'message' => 'Un code PIN existe déjà.',
                ];
            }

            $user->setPin($pin);

            $token = $user->createToken('auth-token')->plainTextToken;

            Log::info('PIN created', ['phone' => $phone]);

            return [
                'success' => true,
                'message' => 'Code PIN créé avec succès.',
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'phone' => $user->phone,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('Create PIN failed', [
                'phone' => $phone,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Une erreur est survenue.',
            ];
        }
    }

    public function loginPin(string $phone, string $pin): array
    {
        try {
            $user = User::where('phone', $phone)->first();

            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'Utilisateur non trouvé.',
                ];
            }

            if (!$user->hasPin()) {
                return [
                    'success' => false,
                    'message' => 'Aucun code PIN configuré.',
                ];
            }

            if (!$user->verifyPin($pin)) {
                return [
                    'success' => false,
                    'message' => 'Code PIN incorrect.',
                ];
            }

            $user->tokens()->delete();
            $token = $user->createToken('auth-token')->plainTextToken;

            Log::info('User logged in', ['phone' => $phone]);

            return [
                'success' => true,
                'message' => 'Connexion réussie.',
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'phone' => $user->phone,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('Login PIN failed', [
                'phone' => $phone,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'Une erreur est survenue.',
            ];
        }
    }

    private function generateOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}