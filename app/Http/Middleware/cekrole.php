<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class cekrole
{
    /**
     * Pemakaian: ->middleware('peran:penjual') atau 'peran:penjual,pengelola'
     */
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        // Tamu → login (cadangan; biasanya sudah ditangani middleware 'auth')
        if (! $user) {
            return redirect()->guest(route('login'));
        }

        // Peran tidak cocok → 403 (tanpa query tambahan: user sudah dimuat)
        abort_unless(in_array($user->peran, $peran, true), 403);

        return $next($request);
    }
}
