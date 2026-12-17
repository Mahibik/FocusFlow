<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when a timer action is not allowed in the current session state
 * (e.g. starting a second session, completing too early).
 */
class TimerException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 409)
    {
        parent::__construct($message);
    }
}
