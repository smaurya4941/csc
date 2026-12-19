<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Requests\Public\ResolveRedirectRequest;
use App\Services\Public\RedirectResolver;
use Illuminate\Http\JsonResponse;

class RedirectController extends PublicController
{
    public function show(ResolveRedirectRequest $request, RedirectResolver $redirects): JsonResponse
    {
        $target = $redirects->resolve($request->normalizedPath());

        abort_if($target === null, 404);

        return response()->json(['data' => ['path' => $target]]);
    }
}
