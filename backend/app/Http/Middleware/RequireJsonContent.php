<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Rejects non-JSON request bodies with 415 (form posts, multipart uploads, etc.). */
class RequireJsonContent
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isJson()) {
            return response()->json(['message' => 'Content-Type must be application/json.'], 415);
        }

        return $next($request);
    }
}
