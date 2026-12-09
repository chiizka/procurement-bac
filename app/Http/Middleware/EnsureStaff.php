<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(! $request->user() || $request->user()->isEndUser(), 403);

        return $next($request);
    }
}