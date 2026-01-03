<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Otp extends Model
{
    use HasFactory;

    protected $fillable = [
        'phone',
        'otp_hash',
        'expires_at',
        'verified_at',
        'attempts',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function isExpired(): bool
    {
        return Carbon::now()->isAfter($this->expires_at);
    }

    public function isVerified(): bool
    {
        return !is_null($this->verified_at);
    }

    public function verify(string $otp): bool
    {
        if ($this->isExpired()) {
            return false;
        }

        if ($this->attempts >= 5) {
            return false;
        }

        $this->attempts++;
        $this->save();

        if (password_verify($otp, $this->otp_hash)) {
            $this->verified_at = Carbon::now();
            $this->save();
            return true;
        }

        return false;
    }

    public static function createForPhone(string $phone, string $otp): self
    {
        self::where('phone', $phone)
            ->whereNull('verified_at')
            ->delete();

        return self::create([
            'phone' => $phone,
            'otp_hash' => password_hash($otp, PASSWORD_BCRYPT),
            'expires_at' => Carbon::now()->addMinutes(10),
            'attempts' => 0,
        ]);
    }
}