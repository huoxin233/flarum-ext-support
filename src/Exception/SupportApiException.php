<?php

namespace LinkRobins\Support\Exception;

use Exception;

/**
 * Domain API error carrying both an HTTP status (400 / 403) and a user-facing detail message.
 */
class SupportApiException extends Exception
{
    public function __construct(
        string $message,
        protected int $httpStatus = 400,
    ) {
        parent::__construct($message);
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }
}
