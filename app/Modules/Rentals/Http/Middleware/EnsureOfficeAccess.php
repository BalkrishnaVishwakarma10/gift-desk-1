<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureOfficeAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canManageOffice()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                abort(Response::HTTP_FORBIDDEN, 'Unauthorized action. Office access required.');
            }

            if ($user?->isFieldStaff()) {
                return redirect()->route('rentals.my-visits');
            }

            abort(Response::HTTP_FORBIDDEN, 'Unauthorized action. Office access required.');
        }

        return $next($request);
    }
}
