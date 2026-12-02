<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Batasi halaman untuk peran tertentu: ->middleware('peran:rt') atau ->middleware('peran:warga').
// Pengguna dengan peran lain diarahkan ke dashboard.
class Peran
{
    public function handle(Request $request, Closure $next, string $peran): Response
    {
        if ($request->user()?->role !== $peran) {
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
