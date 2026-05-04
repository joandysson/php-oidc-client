<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Tests;

use App\Config\Request\Request;
use Joandysson\OidcClient\Exception\AuthenticationException;
use Joandysson\OidcClient\Middleware\RequireOidcAuthMiddleware;
use Joandysson\OidcClient\Service\OidcAuthService;

final class RequireOidcAuthMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->env('OIDC_LOCAL_LOGIN_PATH', '/auth/login');
    }

    public function testAllowsOptionsAndAuthenticatedRequests(): void
    {
        $middleware = new RequireOidcAuthMiddleware();
        self::assertNull($middleware(new Request('OPTIONS', '/api/v1/explores')));

        $_SESSION['oidc_user'] = ['sub' => '1'];
        self::assertNull($middleware(new Request('GET', '/admin')));
    }

    public function testRedirectsHtmlAndDocsRequests(): void
    {
        $_SERVER['REQUEST_URI'] = '/explores';
        $middleware = new RequireOidcAuthMiddleware();
        $response = $middleware(new Request('GET', '/explores'));

        self::assertSame(302, $response?->getStatus());
        self::assertSame('/auth/login?return_to=%2Fexplores', $response?->getHeaders()['Location']);

        $_SERVER['REQUEST_URI'] = '/api/v1/docs';
        $response = $middleware(new Request('GET', '/api/v1/docs'));
        self::assertSame(302, $response?->getStatus());
        self::assertSame('/auth/login?return_to=%2Fapi%2Fv1%2Fdocs', $response?->getHeaders()['Location']);
    }

    public function testReturnsJsonForApiRequests(): void
    {
        $_SERVER['REQUEST_URI'] = '/api/v1/explores';
        $middleware = new RequireOidcAuthMiddleware();
        $response = $middleware(new Request('GET', '/api/v1/explores'));

        self::assertSame(401, $response?->getStatus());
        self::assertSame('unauthenticated', $response?->getJson()['error']);
        self::assertSame('/auth/login?return_to=%2Fapi%2Fv1%2Fexplores', $response?->getJson()['login_url']);
    }

    public function testRefreshesProtectedSessionAndClearsItWhenRefreshFails(): void
    {
        $auth = new class extends OidcAuthService {
            public int $refreshCalls = 0;
            public bool $loggedOut = false;

            public function isAuthenticated(): bool
            {
                return true;
            }

            public function refreshIfNeeded(int $leewaySeconds = 60): ?array
            {
                $this->refreshCalls++;
                return ['sub' => '1'];
            }

            public function logout(): void
            {
                $this->loggedOut = true;
            }
        };

        $middleware = new RequireOidcAuthMiddleware($auth);

        self::assertNull($middleware(new Request('GET', '/admin')));
        self::assertSame(1, $auth->refreshCalls);
        self::assertFalse($auth->loggedOut);

        $failingAuth = new class extends OidcAuthService {
            public bool $loggedOut = false;

            public function isAuthenticated(): bool
            {
                return true;
            }

            public function refreshIfNeeded(int $leewaySeconds = 60): ?array
            {
                throw AuthenticationException::missingRefreshToken();
            }

            public function logout(): void
            {
                $this->loggedOut = true;
            }
        };

        $_SERVER['REQUEST_URI'] = '/admin';
        $middleware = new RequireOidcAuthMiddleware($failingAuth);
        $response = $middleware(new Request('GET', '/admin'));

        self::assertSame(302, $response?->getStatus());
        self::assertTrue($failingAuth->loggedOut);
    }
}
