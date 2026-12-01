<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lindungi endpoint tulis API dengan Bearer token:
 *  - OFFICE_API_TOKEN di .env (token utama, dipakai Hermes), atau
 *  - token tambahan yang dibuat di HQ → Pengaturan → Token API (runner agent, CLI).
 */
class OfficeApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $given = (string) $request->bearerToken();
        $main = (string) config('office.api_token');

        if ($given !== '' && $main !== '' && hash_equals($main, $given)) {
            return $next($request);
        }

        $token = ApiToken::findByPlain($given);
        if ($token) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();

            return $next($request);
        }

        if ($main === '' && ! ApiToken::exists()) {
            return response()->json(['message' => 'OFFICE_API_TOKEN belum diatur di .env'], 503);
        }

        return response()->json(['message' => 'Token tidak valid'], 401);
    }
}
