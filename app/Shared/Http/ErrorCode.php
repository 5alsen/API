<?php

namespace App\Shared\Http;

enum ErrorCode: string
{
    case ValidationError = 'VALIDATION_ERROR';
    case BusinessRuleViolation = 'BUSINESS_RULE_VIOLATION';
    case Unauthenticated = 'UNAUTHENTICATED';
    case Forbidden = 'FORBIDDEN';
    case NotFound = 'NOT_FOUND';
    case MethodNotAllowed = 'METHOD_NOT_ALLOWED';
    case Conflict = 'CONFLICT';
    case UnsupportedMediaType = 'UNSUPPORTED_MEDIA_TYPE';
    case RateLimited = 'RATE_LIMITED';
    case ServerError = 'SERVER_ERROR';

    public static function fromStatus(int $status): self
    {
        return match (true) {
            $status === 401 => self::Unauthenticated,
            $status === 403 => self::Forbidden,
            $status === 404 => self::NotFound,
            $status === 405 => self::MethodNotAllowed,
            $status === 409 => self::Conflict,
            $status === 415 => self::UnsupportedMediaType,
            $status === 422 => self::ValidationError,
            $status === 429 => self::RateLimited,
            default => self::ServerError,
        };
    }
}
