<?php

namespace App\Http\Middleware;

use App\Shared\Exceptions\DomainException;
use App\Shared\Http\ErrorCode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            throw new DomainException('This account is inactive.', ErrorCode::Forbidden, 403, 'inactive_account');
        }

        return $next($request);
    }
}
