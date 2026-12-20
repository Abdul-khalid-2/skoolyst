<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [
            \App\Http\Middleware\ForceCanonicalUrl::class,
        ]);
        $middleware->web(append: [
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
            \App\Http\Middleware\SetNoindexRobotsForAuxiliaryUrls::class,
            // [SK-SEO-009 | 2026-12-19] homepage par Link + Vary headers
            \App\Http\Middleware\AddAgentDiscoveryHeaders::class,
        ]);

        // [SK-SEC-021 | 2026-12-20] Halki CSP global: web group mein hoti to 404 aur auth-redirect par na lagti (auth middleware pehle chalta hai)
        $middleware->append(\App\Http\Middleware\AddContentSecurityPolicy::class);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'localize' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes::class,
            // [SK-SEO-005 | 2026-12-15] Session redirect hata diya: locale sirf URL se tay hota hai. localizationRedirect ab asli redirect class hai (/en/... se bina /en par)
            'localizationRedirect' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            'localeCookieRedirect' => \Mcamara\LaravelLocalization\Middleware\LocaleCookieRedirect::class,
            'localeViewPath' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every /api/* route (including the "Login with Skoolyst" OAuth
        // endpoints) must always return JSON errors, even when the caller
        // is a server-to-server HTTP client that didn't send an
        // "Accept: application/json" header — otherwise an unauthenticated
        // call silently gets an HTML login-page redirect instead of a
        // clean 401 JSON body, which breaks non-browser API consumers.
        $exceptions->shouldRenderJsonWhen(function ($request, \Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
