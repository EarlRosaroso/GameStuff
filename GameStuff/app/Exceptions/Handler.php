<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Throwable;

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
    }

    public function render($request, Throwable $e)
    {
    Log::error($e->getMessage(), ['exception' => $e]);
    return parent::render($request, $e);
    }

    /**
     * The pages show the message of a JSON error, so it must be written for users.
     */
    protected function convertExceptionToArray(Throwable $e)
    {
        $message = match (true) {
            $e->getPrevious() instanceof TokenMismatchException => 'Your session has expired. Reload the page and try again.',
            $e->getPrevious() instanceof ModelNotFoundException => 'This was not found. Reload the page and try again.',
            !$this->isHttpException($e) && !config('app.debug') => 'Something went wrong. Please try again later.',
            default => null,
        };

        return ($message ? ['message' => $message] : []) + parent::convertExceptionToArray($e);
    }
}
