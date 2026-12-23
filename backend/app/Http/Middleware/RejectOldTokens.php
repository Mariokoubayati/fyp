<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RejectOldTokens
{
    /**
     * A token from before the last password change is dead: whoever had the old password is out.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken() !== null && self::isOld($request->user())) {
            throw new AuthenticationException;
        }

        return $next($request);
    }

    /**
     * Refreshing keeps the time of the original sign-in, so an old session cannot renew itself either.
     */
    public static function isOld(User $user): bool
    {
        return $user->password_changed_at !== null
            && (int) Auth::guard('api')->payload()->get('iat') < $user->password_changed_at->getTimestamp();
    }
}
