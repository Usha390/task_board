<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Onno site er iframe e amader page khola atkay (clickjacking)
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Browser ke file er type "anday" korte dey na
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Onno site e jawar shomoy puro URL pathay na
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}