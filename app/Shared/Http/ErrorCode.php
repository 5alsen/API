<?php

namespace App\Shared\Http;

enum ErrorCode: string
{
    case ValidationError = 'VALIDATION_ERROR';
    case BusinessRuleViolation = 'BUSINESS_RULE_VIOLATION';
    case Unauthenticated = 'UNAUTHENTICATED';
    case Forbidden = 'FORBIDDEN';
    case NotFound = 'NOT_FOUND';
    case Conflict = 'CONFLICT';
    case RateLimited = 'RATE_LIMITED';
    case ServerError = 'SERVER_ERROR';

    public static function tryFromStatus(int $status): ?self
    {
        return match ($status) {
            401 => self::Unauthenticated,
            403 => self::Forbidden,
            404 => self::NotFound,
            409 => self::Conflict,
            422 => self::BusinessRuleViolation,
            429 => self::RateLimited,
            500 => self::ServerError,
            default => null,
        };
    }
}
