<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureCandidate;
use App\Http\Middleware\EnsureJobManager;
use App\Http\Middleware\EnsurePanelAccess;
use App\Http\Middleware\EnsureTrainer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('account/*')
            ? route('account.login')
            : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isTrainer()
            ? route('trainer.dashboard')
            : route('admin.dashboard'));
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'candidate' => EnsureCandidate::class,
            'job-manager' => EnsureJobManager::class,
            'panel' => EnsurePanelAccess::class,
            'trainer' => EnsureTrainer::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
