<?php

namespace App\Http\Middleware;

use App\Services\Jammo;
use Closure;
use Illuminate\Http\Request;

/** Sign-in and sign-up pages: signed-in viewers go straight home. */
class SignedOut
{
    public function __construct(private Jammo $jammo) {}

    public function handle(Request $request, Closure $next)
    {
        return $this->jammo->signedIn() ? redirect()->route('home') : $next($request);
    }
}
