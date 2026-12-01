<?php

namespace App\Http\Middleware;

use App\Services\Jammo;
use Closure;
use Illuminate\Http\Request;

/** Pages for signed-in viewers. Others go to sign-in and come back afterwards. */
class SignedIn
{
    public function __construct(private Jammo $jammo) {}

    public function handle(Request $request, Closure $next)
    {
        if (!$this->jammo->signedIn()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Signed out', 'signed_out' => true], 401);
            }
            return redirect()->guest(route('signin'));
        }
        return $next($request);
    }
}
