<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        // API clients get a 401, never a redirect to a login page this API does not have.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // An expired or broken verification link, opened in a browser.
        $exceptions->render(function (InvalidSignatureException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return response()->view('page', [
                    'title' => 'This link no longer works',
                    'message' => 'Verification links last one hour. Open the UniCircle app, go to Profile and tap "Resend verification email".',
                ], 403);
            }
        });

        // A missing record (often one deleted after a notification pointed to it) gets a plain message,
        // never "No query results for model [App\Models\Event] 12".
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->is('api/*') && $exception->getPrevious() instanceof ModelNotFoundException) {
                return response()->json(['message' => 'This was removed or no longer exists.'], 404);
            }
        });
    })->create();
