<?php

namespace App\Exceptions;

use RuntimeException;

/** No sign-in, or the API stopped accepting it (expired, revoked, signed out elsewhere). */
class SignedOutException extends RuntimeException
{
    public function __construct(public readonly bool $expired = false)
    {
        parent::__construct('Signed out');
    }
}
