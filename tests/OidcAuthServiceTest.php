<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Tests;

use Joandysson\OidcClient\Config\OidcClientConfig;
use Joandysson\OidcClient\Exception\AuthenticationException;
use Joandysson\OidcClient\Service\OidcAuthService;
use Joandysson\OidcClient\Service\OidcHttpService;
use Joandysson\OidcClient\Service\OidcSessionService;
use Joandysson\OidcClient\Service\OidcUrlService;

final class OidcAuthServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->env('APP_URL', 'http://localhost:8081');
        $this->env('OIDC_ISSUER_URL', 'http://localhost');
        $this->env('OIDC_CLIENT_ID', 'toolz');
        $this->env('OIDC_CLIENT_SECRET', 'secret');
    }

    public function testAuthorizeUrlStoresFlow(): void
    {
        $service = new OidcAuthService();

        $url = $service->authorizeUrl('/admin');

        self::assertStringContainsString('http://localhost/oauth/authorize?', $url);
        self::assertStringContainsString('client_id=toolz', $url);
        self::assertStringContainsString('redirect_uri=http%3A%2F%2Flocalhost%3A8081%2Fauth%2Fcallback', $url);
        self::assertSame('/admin', $_SESSION[OidcSessionService::AUTH_SESSION_KEY]['return_to']);
        self::assertNotEmpty($_SESSION[OidcSessionService::AUTH_SESSION_KEY]['state']);
        self::assertNotEmpty($_SESSION[OidcSessionService::AUTH_SESSION_KEY]['code_verifier']);
    }

    public function testHandleCallbackSuccessWithClientSecret(): void
    {
        $session = new OidcSessionService();
        $session->storeFlow([
            'state' => 'abc',
            'code_verifier' => 'verifier',
            'return_to' => '/dashboard',
        ]);

        $http = new class extends OidcHttpService {
            public array $tokenForm = [];

            public function __construct()
            {
            }

            public function token(array $form): array
            {
                $this->tokenForm = $form;
                return ['access_token' => 'jwt-token', 'refresh_token' => 'refresh-token'];
            }

            public function userInfo(string $accessToken): array
            {
                return ['sub' => '1', 'email' => 'user@example.com', 'name' => 'User'];
            }
        };

        $service = new OidcAuthService(new OidcClientConfig(), $session, $http, new OidcUrlService());

        $returnTo = $service->handleCallback('code-123', 'abc');

        self::assertSame('/dashboard', $returnTo);
        self::assertSame('secret', $http->tokenForm['client_secret']);
        self::assertSame('jwt-token', $_SESSION[OidcSessionService::USER_SESSION_KEY]['access_token']);
        self::assertNull($session->flow());
        self::assertTrue($service->isAuthenticated());
    }

    public function testHandleCallbackSuccessWithoutClientSecret(): void
    {
        putenv('OIDC_CLIENT_SECRET');
        unset($_ENV['OIDC_CLIENT_SECRET']);

        $session = new OidcSessionService();
        $session->storeFlow([
            'state' => 'state',
            'code_verifier' => 'verifier',
            'return_to' => '/profile',
        ]);

        $http = new class extends OidcHttpService {
            public array $tokenForm = [];

            public function __construct()
            {
            }

            public function token(array $form): array
            {
                $this->tokenForm = $form;
                return ['access_token' => 'jwt-token'];
            }

            public function userInfo(string $accessToken): array
            {
                return ['sub' => '2', 'email' => 'public@example.com'];
            }
        };

        $service = new OidcAuthService(new OidcClientConfig(), $session, $http, new OidcUrlService());

        self::assertSame('/profile', $service->handleCallback('code', 'state'));
        self::assertArrayNotHasKey('client_secret', $http->tokenForm);
    }

    public function testHandleCallbackRejectsInvalidScenarios(): void
    {
        $service = new OidcAuthService();

        try {
            $service->handleCallback('code', 'state');
            self::fail('Expected exception');
        } catch (AuthenticationException $exception) {
            self::assertSame('missing_auth_flow', $exception->getMessage());
        }

        $_SESSION[OidcSessionService::AUTH_SESSION_KEY] = ['state' => 'abc', 'code_verifier' => 'v'];

        try {
            $service->handleCallback('', 'abc');
            self::fail('Expected exception');
        } catch (AuthenticationException $exception) {
            self::assertSame('missing_authorization_code', $exception->getMessage());
        }

        try {
            $service->handleCallback('code', 'wrong');
            self::fail('Expected exception');
        } catch (AuthenticationException $exception) {
            self::assertSame('invalid_state', $exception->getMessage());
        }
    }

    public function testHandleCallbackRejectsMissingTokenAndInvalidUserInfo(): void
    {
        $session = new OidcSessionService();
        $session->storeFlow(['state' => 'abc', 'code_verifier' => 'v', 'return_to' => '/']);

        $missingTokenHttp = new class extends OidcHttpService {
            public function __construct()
            {
            }

            public function token(array $form): array
            {
                return ['refresh_token' => 'x'];
            }
        };

        $service = new OidcAuthService(new OidcClientConfig(), $session, $missingTokenHttp, new OidcUrlService());

        try {
            $service->handleCallback('code', 'abc');
            self::fail('Expected exception');
        } catch (AuthenticationException $exception) {
            self::assertSame('missing_access_token', $exception->getMessage());
        }

        $session->storeFlow(['state' => 'xyz', 'code_verifier' => 'v', 'return_to' => '/']);
        $invalidUserHttp = new class extends OidcHttpService {
            public function __construct()
            {
            }

            public function token(array $form): array
            {
                return ['access_token' => 'jwt'];
            }

            public function userInfo(string $accessToken): array
            {
                return ['email' => 'missing-sub@example.com'];
            }
        };

        $service = new OidcAuthService(new OidcClientConfig(), $session, $invalidUserHttp, new OidcUrlService());

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('invalid_user_info');
        $service->handleCallback('code', 'xyz');
    }

    public function testHelperUrlsAndLogoutProxyToServices(): void
    {
        $service = new OidcAuthService();
        $_SESSION[OidcSessionService::AUTH_SESSION_KEY] = ['state' => 'abc'];
        $_SESSION[OidcSessionService::USER_SESSION_KEY] = ['sub' => '1'];

        self::assertSame('http://localhost/register?client_id=toolz', $service->registerUrl());
        self::assertSame('http://localhost/forgot-password', $service->forgotPasswordUrl());
        self::assertStringContainsString('/oauth/logout?', $service->providerLogoutUrl());
        self::assertSame('1', $service->currentUser()['sub']);

        $service->logout();

        self::assertNull($service->currentUser());
        self::assertFalse($service->isAuthenticated());
    }
}
