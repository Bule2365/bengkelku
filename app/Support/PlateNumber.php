<?php

declare(strict_types=1);

namespace App\Support;

class PlateNumber
{
    public function __construct(public readonly string $value) {}

    public static function normalize(string $plate): self
    {
        $value = strtoupper(preg_replace('/\s+/', '', $plate));

        if (! preg_match('/^[A-Z0-9]+$/', $value)) {
            throw new \InvalidArgumentException('Nomor polisi hanya boleh huruf besar dan angka tanpa spasi.');
        }

        return new self($value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
