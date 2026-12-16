<?php

declare(strict_types=1);

namespace Tests\Unit;

use AltoRouter;
use PHPUnit\Framework\TestCase;

final class RoutesTest extends TestCase
{
    public function testDeclaredRoutesMatch(): void
    {
        $web = require BASE_PATH . '/config/routes_web.php';
        $api = require BASE_PATH . '/config/routes_api.php';
        $alto = new AltoRouter();
        foreach (array_merge($web, $api) as $route) {
            $alto->map($route[0], $route[1], $route[2]);
        }

        $this->assertNotFalse($alto->match('/', 'GET'));
        $this->assertNotFalse($alto->match('/login', 'GET'));
        $this->assertNotFalse($alto->match('/register', 'POST'));
        $this->assertNotFalse($alto->match('/logout', 'POST'));
        $this->assertNotFalse($alto->match('/forgot-password', 'GET'));
        $this->assertNotFalse($alto->match('/forgot-password', 'POST'));
        $this->assertNotFalse($alto->match('/reset-password', 'GET'));
        $this->assertNotFalse($alto->match('/reset-password', 'POST'));
        $this->assertNotFalse($alto->match('/api/login', 'POST'));
        $this->assertNotFalse($alto->match('/api/register', 'POST'));
        $this->assertNotFalse($alto->match('/api/forgot-password', 'POST'));
        $this->assertNotFalse($alto->match('/api/reset-password', 'POST'));
        $this->assertFalse($alto->match('/todos', 'GET'));
        $this->assertFalse($alto->match('/users', 'GET'));
        $this->assertFalse($alto->match('/teams', 'GET'));
        $this->assertFalse($alto->match('/api/todos', 'GET'));
        $this->assertFalse($alto->match('/nope', 'GET'));
    }
}
