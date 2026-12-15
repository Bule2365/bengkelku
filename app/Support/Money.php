<?php

declare(strict_types=1);

namespace App\Support;

class Money
{
    public function __construct(public readonly int $amount) {}

    public static function fromInt(int $amount): self
    {
        return new self($amount);
    }

    public static function roundHalfUp(float $value): self
    {
        return new self((int) round($value));
    }

    public function add(self $other): self
    {
        return new self($this->amount + $other->amount);
    }

    public function subtract(self $other): self
    {
        return new self($this->amount - $other->amount);
    }

    public function multiply(float $factor): self
    {
        return new self(self::roundHalfUp($this->amount * $factor)->amount);
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function isPositive(): bool
    {
        return $this->amount > 0;
    }

    public function format(): string
    {
        return number_format($this->amount, 0, ',', '.');
    }

    public function __toString(): string
    {
        return 'Rp '.$this->format();
    }
}
