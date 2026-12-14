<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKelurahan
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isKelurahan(), 403, 'Akses ditolak. Halaman ini hanya dapat diakses oleh akun Kelurahan.');

        return $next($request);
    }
}
