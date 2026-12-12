<?php

declare(strict_types=1);

use App\Http\Middleware\AddInvitationToSession;
use App\Http\Middleware\ConfigureNightwatchSampling;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Monicahq\Cloudflare\Http\Middleware\TrustProxies as CloudflareTrustProxies;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withCommands([
        base_path('routes/console.php'),
        base_path('routes/console-dev.php'),
        base_path('routes/schedule.php'),
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(prepend: [
            ConfigureNightwatchSampling::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->replace(
            TrustProxies::class,
            CloudflareTrustProxies::class,
        );

        /**
         * AddInvitationToSession should always run before auth or on unauthenticated we would
         * be redirected away and never get to add the invitation to the session.
         */
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: AddInvitationToSession::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontTruncateRequestExceptions();

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if (
                in_array($response->getStatusCode(), [404, 403], true)
                || (app()->isProduction() && $response->getStatusCode() >= 500)
            ) {
                return Inertia::render('misc/Error', ['code' => $response->getStatusCode()])
                    ->toResponse($request)
                    ->setStatusCode($response->getStatusCode());
            }

            if (! $request->inertia()) {
                return $response;
            }

            if ($exception instanceof ValidationException) {
                return $response;
            }

            if ($exception instanceof ThrottleRequestsException) {
                toast()->error(trans('Too many requests. Please try again later.'));

                return back();
            }

            if ($response->getStatusCode() >= 500) {
                if (app()->isProduction()) {
                    toast()->error('Something went wrong with the request. We have been notified.');
                } else {
                    toast()->error('Dev: '.$exception->getMessage());
                }
            } else {
                toast()->error($exception->getMessage());
            }

            return back();
        });
    })->create();
