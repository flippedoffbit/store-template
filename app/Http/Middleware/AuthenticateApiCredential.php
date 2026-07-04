<?php

namespace App\Http\Middleware;

use App\Models\ApiCredential;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer token shape: "Authorization: Bearer {key_id}.{secret}". The secret
 * is never stored — only its hash (api_credentials.secret_hash) — so this
 * is the only place credentials are actually verified.
 */
class AuthenticateApiCredential
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization', '');

        if (! Str::startsWith($header, 'Bearer ')) {
            abort(401, 'Missing bearer token.');
        }

        [$keyId, $secret] = array_pad(explode('.', substr($header, 7), 2), 2, null);

        if (! $keyId || ! $secret) {
            abort(401, 'Malformed bearer token.');
        }

        $credential = ApiCredential::query()->where('key_id', $keyId)->whereNull('revoked_at')->first();

        if ($credential === null || ! Hash::check($secret, $credential->secret_hash)) {
            abort(401, 'Invalid credentials.');
        }

        $credential->update(['last_used_at' => now()]);
        $request->attributes->set('apiCredential', $credential);

        return $next($request);
    }
}
