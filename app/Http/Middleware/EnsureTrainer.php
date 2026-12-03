<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTrainer
{
    public function handle(Request $request, Closure $next): Response
    {
        $trainer = $request->user()?->trainer;

        abort_unless(
            $request->user()?->isTrainer()
                && $trainer?->is_active,
            403,
        );

        return $next($request);
    }
}
