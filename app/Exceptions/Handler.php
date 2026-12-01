<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use App\Exceptions\ApiException;
use App\Exceptions\SignedOutException;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->ignore(SignedOutException::class);
        $this->ignore(ApiException::class);

        // The API stopped accepting the sign-in: back to sign-in, then back here.
        $this->renderable(function (SignedOutException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Signed out', 'signed_out' => true], 401);
            }
            return redirect()->guest(route('signin'))->with('expired', $e->expired);
        });

        $this->renderable(function (ApiException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'code' => $e->errorCode] + $e->body,
                    $e->status ?: 503);
            }
            return response()->view('error', ['message' => $e->getMessage()], $e->status === 404 ? 404 : ($e->status ?: 503));
        });
    }
}
