<?php

declare(strict_types=1);

namespace App\Support;

class Phone
{
    public function __construct(public readonly string $value) {}

    public static function normalize(string $phone): self
    {
        $digits = preg_replace('/\D/', '', $phone);

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '62')) {
            // already normalized
        } elseif (str_starts_with($digits, '+62')) {
            $digits = '62'.substr($digits, 3);
        }

        return new self($digits);
    }

    public function isValid(): bool
    {
        return (bool) preg_match('/^62[0-9]{7,13}$/', $this->value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
