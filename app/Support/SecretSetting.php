<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Throwable;

/** Settings of type "secret" (API keys, SMTP password) are stored encrypted and never shown again. */
class SecretSetting
{
    public static function get(string $key): ?string
    {
        $stored = setting($key);
        if (! $stored) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return null;
        }
    }

    public static function encrypt(string $value): string
    {
        return Crypt::encryptString($value);
    }
}
