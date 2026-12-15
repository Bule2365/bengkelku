<?php

declare(strict_types=1);

namespace App\Support\Captcha;

use Illuminate\Support\Facades\Log;

class LocalCaptchaVerifier implements CaptchaVerifier
{
    public function verify(string $token, string $remoteIp): bool
    {
        // Implementasi lokal untuk development dan pengujian.
        // Terima semua token non-kosong; catat ke log untuk audit.
        if ($token === '') {
            return false;
        }

        Log::info('captcha.local_verified', ['remote_ip' => $remoteIp, 'token_prefix' => substr($token, 0, 8)]);

        return true;
    }
}
