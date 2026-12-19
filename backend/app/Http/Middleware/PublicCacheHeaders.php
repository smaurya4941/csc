<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cache headers and conditional requests for anonymous public reads. Only
 * successful GET/HEAD responses are cacheable; everything else is untouched.
 */
class PublicCacheHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! $request->isMethodCacheable() || $response->getStatusCode() !== 200) {
            return $response;
        }

        $seconds = (int) config('prachaar.public_api.cache_seconds');

        if ($seconds <= 0) {
            $response->headers->set('Cache-Control', 'no-store');

            return $response;
        }

        $response->headers->set('Cache-Control', "public, max-age={$seconds}, stale-while-revalidate=".($seconds * 5));
        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
