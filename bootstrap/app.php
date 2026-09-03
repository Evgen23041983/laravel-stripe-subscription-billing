<?php

use App\Console\Commands\SendLumoraTrialEndingEmails;
use App\Http\Middleware\AddNumber;
use App\Http\Middleware\AddPin;
use App\Http\Middleware\checkData;
use App\Http\Middleware\LumoraApiKeyAuth;
use App\Http\Middleware\IdexCallbackAuth;
use App\Http\Middleware\Notification;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'add.number' => AddNumber::class,
            'add.pin' => AddPin::class,
            'api.key' => checkData::class,
            'notification' => Notification::class,
            'idex.callback' => IdexCallbackAuth::class,
            'lumora.key' => LumoraApiKeyAuth::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        // Hourly, not daily — the command's own reminder window is now
        // ~12h before trial end (was 48h/daily), which a once-a-day run
        // could easily miss entirely. See SendLumoraTrialEndingEmails
        // for the matching hour-aligned window.
        $schedule->command(SendLumoraTrialEndingEmails::class)->hourly();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
