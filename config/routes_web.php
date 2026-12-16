<?php

declare(strict_types=1);

use App\Middleware\AuthMiddleware;
use App\Middleware\LoggingMiddleware;

/**
 * Routes HTML uniquement. CSRF auto sur POST (voir Core\Router).
 *
 * @return list<array{0: string, 1: string, 2: string, 3?: array{middleware?: list<class-string>}}>
 */
return [
    ['GET', '/', 'App\\Web\\Controllers\\AuthController#home', ['middleware' => [LoggingMiddleware::class]]],

    ['GET', '/login', 'App\\Web\\Controllers\\AuthController#showLogin'],
    ['POST', '/login', 'App\\Web\\Controllers\\AuthController#login'],
    ['GET', '/register', 'App\\Web\\Controllers\\AuthController#showRegister'],
    ['POST', '/register', 'App\\Web\\Controllers\\AuthController#register'],
    ['POST', '/logout', 'App\\Web\\Controllers\\AuthController#logout', ['middleware' => [AuthMiddleware::class]]],

    // Mot de passe oublié : formulaire, envoi (PHP mail() ou Mailjet), puis nouveau mot de passe.
    ['GET', '/forgot-password', 'App\\Web\\Controllers\\AuthController#showForgot'],
    ['POST', '/forgot-password', 'App\\Web\\Controllers\\AuthController#sendResetLink'],
    ['GET', '/reset-password', 'App\\Web\\Controllers\\AuthController#showReset'],
    ['POST', '/reset-password', 'App\\Web\\Controllers\\AuthController#resetPassword'],
];
