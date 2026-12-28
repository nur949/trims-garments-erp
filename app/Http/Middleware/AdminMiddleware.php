<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panel access: the account must be active, have a role (or be a super admin)
 * and work in at least one active company. admin:<module> also needs the
 * view permission on that module.
 */
class AdminMiddleware
{
    public function handle(Request $request, Closure $next, ?string $module = null): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessAdmin() || $user->companyIds() === []) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->with('error', 'This account cannot sign in right now. Ask an administrator.');
        }

        if ($module && ! $user->canDo($module)) {
            if ($module === 'dashboard') {
                return redirect()->to($user->homeUrl());
            }
            abort(403, 'Your role does not include this section.');
        }

        return $next($request);
    }
}
