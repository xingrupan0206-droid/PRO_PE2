<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Providers\Afspraak\Overzicht;
use App\Providers\Afspraak\Toevoegen;
use App\Providers\Afspraak\Wijzigen;
use App\Providers\Dashboard\Afspraak as DashboardAfspraak;
use Illuminate\Database\LostConnectionException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $isDatabaseConnectionFailure = function (Throwable $exception): bool {
            for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
                if ($cause instanceof LostConnectionException) {
                    return true;
                }

                if ($cause instanceof PDOException) {
                    $driverCode = (int) ($cause->errorInfo[1] ?? $cause->getCode());

                    if (in_array($driverCode, [1044, 1045, 1049, 2002, 2003, 2005, 2006], true)) {
                        return true;
                    }
                }

                $message = strtolower($cause->getMessage());

                if (str_contains($message, 'could not find driver')
                    || str_contains($message, 'unable to open database file')
                    || str_contains($message, 'connection refused')
                    || str_contains($message, 'actively refused')
                    || str_contains($message, 'connection timed out')
                    || str_contains($message, 'server has gone away')) {
                    return true;
                }
            }

            return false;
        };

        $afspraakRoutes = ['afspraken.overzicht', 'afspraken.create', 'afspraken.beschikbaarheid', 'afspraken.store', 'afspraken.edit', 'afspraken.update', 'afspraken.cancel', 'afspraken.destroy'];
        $isAfspraakRoute = fn (Request $request): bool => $request->routeIs(...$afspraakRoutes);
        $isDashboardRoute = fn (Request $request): bool => $request->routeIs('dashboard');

        $renderAfspraakFout = function (Request $request): Response {
            if ($request->routeIs('afspraken.beschikbaarheid')) {
                return response()->json([
                    'message' => Toevoegen::VERBINDINGSMELDING,
                ], 503);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => Toevoegen::FOUTMELDING,
                ], 503);
            }

            if ($request->routeIs('afspraken.create', 'afspraken.store')) {
                $melding = $request->routeIs('afspraken.store') ? Toevoegen::FOUTMELDING : null;

                return response()->view('afspraken.nieuw', Toevoegen::foutData($melding) + ['verbindingOnbeschikbaar' => true]);
            }

            if ($request->routeIs('afspraken.edit', 'afspraken.update')) {
                return response()->view('afspraken.nieuw', Wijzigen::foutData($request->route('afspraak')) + ['verbindingOnbeschikbaar' => true]);
            }

            if ($request->routeIs('afspraken.overzicht', 'afspraken.cancel', 'afspraken.destroy')) {
                return response()->view('afspraken.overzicht', Overzicht::foutData() + ['verbindingOnbeschikbaar' => true]);
            }

            return response(Toevoegen::FOUTMELDING, 503);
        };

        $exceptions->render(function (Throwable $exception, Request $request) use ($isDatabaseConnectionFailure, $isAfspraakRoute, $isDashboardRoute, $renderAfspraakFout): Response|false {
            if (! $isAfspraakRoute($request) && ! $isDashboardRoute($request)) {
                return false;
            }

            if (! $isDatabaseConnectionFailure($exception)) {
                return false;
            }

            if ($isDashboardRoute($request)) {
                return response()->view('dashboard-fout', [
                    'foutmelding' => DashboardAfspraak::FOUTMELDING,
                ], 503);
            }

            return $renderAfspraakFout($request);
        });
    })->create();
