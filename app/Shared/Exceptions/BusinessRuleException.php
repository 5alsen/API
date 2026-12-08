<?php

namespace App\Shared\Exceptions;

use RuntimeException;

class BusinessRuleException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 422,
        public readonly string $errorCode = 'business_rule',
    ) {
        parent::__construct($message);
    }
}
