<?php

declare(strict_types=1);

namespace App\Support;

class DomainError extends \Exception
{
    public string $errorCode;

    public function __construct(
        string $errorCode,
        string $message,
        public readonly int $httpStatus = 400,
        public readonly array $details = [],
        ?\Throwable $previous = null
    ) {
        $this->errorCode = $errorCode;
        parent::__construct($message, 0, $previous);
    }

    public function code(): string
    {
        return $this->errorCode;
    }

    public function toArray(): array
    {
        return array_filter([
            'code' => $this->errorCode,
            'message' => $this->getMessage(),
            'details' => $this->details ?: null,
        ]);
    }
}
