<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInternalToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = (string) config('services.internal_api.token', env('INTERNAL_API_TOKEN', ''));
        $providedToken = $request->bearerToken() ?: $request->header('X-Internal-Token');

        if ($configuredToken === '' || ! hash_equals($configuredToken, (string) $providedToken)) {
            return response()->json(['message' => 'Unauthorized ingestion client.'], 401);
        }

        return $next($request);
    }
}
