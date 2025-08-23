<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use App\Http\Middleware\AdminOrSuperAdmin;
use App\Http\Middleware\Ability;
use App\Http\Middleware\SuperAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ApiRateLimit;
use App\Http\Middleware\ApiLogger;
use App\Http\Middleware\ApiCacheMiddleware;
use App\Http\Middleware\ConfigureUploadLimits;
use App\Http\Middleware\CheckDotmAccess;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Global middleware for all requests
        $middleware->append(SecurityHeaders::class);
        $middleware->append(ConfigureUploadLimits::class);
        
        // API-specific middleware
        $middleware->appendToGroup('api', [
            ApiLogger::class,
            ApiRateLimit::class . ':120,1', // 120 requests per minute
            ApiCacheMiddleware::class,
        ]);
        
        $middleware->alias([
            'jwt.auth'   => \Tymon\JWTAuth\Http\Middleware\Authenticate::class,
            'admin.super' => AdminOrSuperAdmin::class,
            'ability'     => Ability::class,
            'superadmin' => SuperAdmin::class,
            'dotm.access' => CheckDotmAccess::class,
            'api.rate'   => ApiRateLimit::class,
            'api.log'    => ApiLogger::class,
            'api.cache'  => ApiCacheMiddleware::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        // Clean up notifications with smart retention policy, runs daily at 2:00 AM
        $schedule->command('notifications:cleanup --read-days=1 --unread-days=7 --admin-days=2')
                 ->daily()
                 ->at('02:00')
                 ->description('Clean up old notifications with smart retention');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();