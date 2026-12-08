<?php

namespace App\Shared\Exceptions;

use App\Shared\Http\ErrorCode;
use RuntimeException;

class DomainException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ErrorCode $errorCode,
        public readonly int $status,
        public readonly ?string $subCode = null,
    ) {
        parent::__construct($message);
    }

    public function subCode(): ?string
    {
        return $this->subCode;
    }

    public static function businessRule(string $message, ?string $subCode = null): self
    {
        return new self($message, ErrorCode::BusinessRuleViolation, 422, $subCode);
    }

    public static function conflict(string $message, ?string $subCode = null): self
    {
        return new self($message, ErrorCode::Conflict, 409, $subCode);
    }

    public static function notFound(string $message, ?string $subCode = null): self
    {
        return new self($message, ErrorCode::NotFound, 404, $subCode);
    }
}
