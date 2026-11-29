<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lindungi endpoint tulis API dengan Bearer token (OFFICE_API_TOKEN di .env).
 * Hermes mengirim: Authorization: Bearer <token>
 */
class OfficeApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('office.api_token');

        if ($expected === '') {
            return response()->json(['message' => 'OFFICE_API_TOKEN belum diatur di .env'], 503);
        }

        if (! hash_equals($expected, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Token tidak valid'], 401);
        }

        return $next($request);
    }
}
