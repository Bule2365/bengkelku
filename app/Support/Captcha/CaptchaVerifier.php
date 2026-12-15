<?php

declare(strict_types=1);

namespace App\Support\Captcha;

interface CaptchaVerifier
{
    public function verify(string $token, string $remoteIp): bool;
}
