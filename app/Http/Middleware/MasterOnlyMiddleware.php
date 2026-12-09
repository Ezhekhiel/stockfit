<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MasterOnlyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || ! Auth::user()->isMaster()) {
            abort(403, 'Akses ditolak. Hanya Master (NIK 187225) yang dapat mengakses halaman ini.');
        }

        return $next($request);
    }
}
