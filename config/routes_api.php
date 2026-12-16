<?php

declare(strict_types=1);

use App\Middleware\CorsMiddleware;

/**
 * Routes JSON uniquement (préfixe /api). Pas de CSRF : jeton Bearer.
 *
 * @return list<array{0: string, 1: string, 2: string, 3?: array{middleware?: list<class-string>}}>
 */
return [
    ['POST', '/api/register', 'App\\Api\\Controllers\\AuthController#register', ['middleware' => [CorsMiddleware::class]]],
    ['POST', '/api/login', 'App\\Api\\Controllers\\AuthController#login', ['middleware' => [CorsMiddleware::class]]],
    // Même parcours en JSON. driver = mail | mailjet dans le corps de la requête.
    ['POST', '/api/forgot-password', 'App\\Api\\Controllers\\AuthController#forgotPassword', ['middleware' => [CorsMiddleware::class]]],
    ['POST', '/api/reset-password', 'App\\Api\\Controllers\\AuthController#resetPassword', ['middleware' => [CorsMiddleware::class]]],
];
