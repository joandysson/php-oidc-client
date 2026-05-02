<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Tests;

use App\Config\Request\Request;
use Joandysson\OidcClient\Middleware\StartSessionMiddleware;

final class StartSessionMiddlewareTest extends TestCase
{
    public function testStartsSessionWithConfiguredCookieName(): void
    {
        $this->env('SESSION_COOKIE_NAME', 'devot_session');
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['SERVER_PORT'] = '443';

        $middleware = new StartSessionMiddleware();
        $response = $middleware(new Request('GET', '/'));

        self::assertNull($response);
        self::assertSame(PHP_SESSION_ACTIVE, session_status());
        self::assertSame('devot_session', session_name());
        session_write_close();
    }

    public function testNoopsWhenSessionAlreadyActive(): void
    {
        session_name('existing_session');
        session_start();

        $middleware = new StartSessionMiddleware();
        $response = $middleware(new Request('GET', '/'));

        self::assertNull($response);
        self::assertSame('existing_session', session_name());
        session_write_close();
    }
}
