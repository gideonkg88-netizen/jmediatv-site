<?php

namespace App\Exceptions;

use RuntimeException;

/** The API refused a request (status >= 400), or couldn't be reached (status 0). */
class ApiException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        string $message,
        public readonly ?string $errorCode = null,
        public readonly array $body = [],
    ) {
        parent::__construct($message);
    }

    public function unreachable(): bool
    {
        return $this->status === 0;
    }
}
