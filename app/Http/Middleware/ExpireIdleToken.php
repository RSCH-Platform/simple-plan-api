<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class ExpireIdleToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($token = $request->bearerToken()) {
            $accessToken = PersonalAccessToken::findToken($token);

            if ($accessToken && ($accessToken->last_used_at ?? $accessToken->created_at)->lte(now()->subHours(3))) {
                $accessToken->delete();
            }
        }

        return $next($request);
    }
}
