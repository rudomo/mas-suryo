<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConfinePicUsers
{
    /** PIC-only users (role pic without admin or teknisi) can only use the PIC portal. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasRole('pic') && ! $user->hasAnyRole(['admin', 'teknisi'])) {
            return redirect()->route('pic_portal.index');
        }

        return $next($request);
    }
}
