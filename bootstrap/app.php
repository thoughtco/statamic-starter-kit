<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Statamic\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Vigilance\Vigilance;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule) {
        // vigilance maintenance: keep its tables bounded, capture metrics
        // snapshots and keep the scheduled task monitors in sync
        if (! class_exists(Vigilance::class)) {
            return;
        }

        $schedule->command('vigilance:prune')->daily();
        $schedule->command('vigilance:snapshot')->everyFiveMinutes();
        $schedule->command('vigilance:schedule-sync')->hourly();
    })
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() != 403) {
                return;
            }

            return new Response(View::make('errors.403')->layout(config('statamic.system.layout', 'layout')), 403, []);
        });
    })->create();
