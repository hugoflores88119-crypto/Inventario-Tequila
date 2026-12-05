<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiKey
{
    /**
     * Protege la API con una clave compartida mientras no hay login de usuarios.
     * Si API_KEY está vacío, la API queda abierta (solo para desarrollo local).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.api.key', '');

        if ($expected !== '') {
            $provided = (string) $request->header('X-Api-Key', '');

            if (! hash_equals($expected, $provided)) {
                return response()->json(['message' => 'API key inválida'], 401);
            }
        }

        return $next($request);
    }
}
