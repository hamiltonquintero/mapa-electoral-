<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de verificación 2FA.
 *
 * Con el nuevo flujo basado en token temporal (no sesión PHP), el token
 * Sanctum SOLO se emite tras completar la verificación 2FA exitosamente.
 * Por lo tanto, si el request llega aquí con un token válido, ya pasó el 2FA.
 *
 * Este middleware queda como punto de extensión futuro (ej: verificar
 * flag en la BD si se quiere forzar re-verificación periódica).
 */
class Check2FA
{
    public function handle(Request $request, Closure $next): Response
    {
        // El token Sanctum solo existe si el usuario completó el login
        // (incluyendo 2FA si lo tiene habilitado). No se necesita verificar
        // ninguna sesión adicional.
        return $next($request);
    }
}
