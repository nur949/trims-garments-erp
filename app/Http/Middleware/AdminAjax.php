<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The staff panel submits forms with fetch(). A redirect would make fetch
 * follow it blindly, so for those requests the target goes back as JSON and
 * the panel loads it itself. Flash messages stay in the session for that load.
 */
class AdminAjax
{
    public const HEADER = 'X-Admin-Ajax';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->headers->has(self::HEADER) && $response instanceof RedirectResponse) {
            return new JsonResponse(['redirect' => $response->getTargetUrl()]);
        }

        return $response;
    }
}
