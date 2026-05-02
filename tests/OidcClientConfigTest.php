<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Tests;

use Joandysson\OidcClient\Config\OidcClientConfig;
use Joandysson\OidcClient\Exception\ConfigurationException;

final class OidcClientConfigTest extends TestCase
{
    public function testReadsConfiguredValuesAndNormalizesPaths(): void
    {
        $this->env('APP_URL', 'http://localhost:8081/');
        $this->env('OIDC_ISSUER_URL', 'http://localhost/');
        $this->env('OIDC_HTTP_BASE_URL', 'http://oidc.internal/');
        $this->env('OIDC_CLIENT_ID', 'toolz');
        $this->env('OIDC_CLIENT_SECRET', 'secret');
        $this->env('OIDC_REDIRECT_URI', 'http://localhost:8081/callback');
        $this->env('OIDC_SCOPES', 'openid email');
        $this->env('SESSION_COOKIE_NAME', 'devot_session');
        $this->env('OIDC_LOGIN_PATH', 'login');
        $this->env('OIDC_LOCAL_LOGIN_PATH', 'auth/login');
        $this->env('OIDC_REGISTER_PATH', 'register');
        $this->env('OIDC_FORGOT_PASSWORD_PATH', 'forgot-password');
        $this->env('OIDC_LOGOUT_PATH', 'oauth/logout');
        $this->env('OIDC_POST_LOGOUT_REDIRECT_URI', 'http://localhost:8081/bye');
        $this->env('OIDC_HTTP_TIMEOUT', '22');

        $config = new OidcClientConfig();

        self::assertSame('http://localhost', $config->issuer());
        self::assertSame('http://oidc.internal', $config->backchannelBaseUrl());
        self::assertSame('toolz', $config->clientId());
        self::assertSame('secret', $config->clientSecret());
        self::assertSame('http://localhost:8081/callback', $config->redirectUri());
        self::assertSame('openid email', $config->scope());
        self::assertSame('devot_session', $config->sessionCookieName());
        self::assertSame('/login', $config->loginPath());
        self::assertSame('/auth/login', $config->localLoginPath());
        self::assertSame('/register', $config->registerPath());
        self::assertSame('/forgot-password', $config->forgotPasswordPath());
        self::assertSame('/oauth/logout', $config->logoutPath());
        self::assertSame('http://localhost:8081/bye', $config->postLogoutRedirectUri());
        self::assertSame(22, $config->timeout());
    }

    public function testUsesFallbacksWhenOptionalValuesAreMissing(): void
    {
        $this->env('APP_URL', 'http://localhost:8081');
        $this->env('OIDC_ISSUER_URL', 'http://localhost');
        $this->env('OIDC_CLIENT_ID', 'toolz');

        $config = new OidcClientConfig();

        self::assertSame('http://localhost', $config->backchannelBaseUrl());
        self::assertNull($config->clientSecret());
        self::assertSame('http://localhost:8081/auth/callback', $config->redirectUri());
        self::assertSame('openid profile email', $config->scope());
        self::assertSame('oidc_session', $config->sessionCookieName());
        self::assertSame('/login', $config->loginPath());
        self::assertSame('/auth/login', $config->localLoginPath());
        self::assertSame('/register', $config->registerPath());
        self::assertSame('/forgot-password', $config->forgotPasswordPath());
        self::assertSame('/oauth/logout', $config->logoutPath());
        self::assertSame('http://localhost:8081/', $config->postLogoutRedirectUri());
        self::assertSame(15, $config->timeout());
    }

    public function testThrowsForMissingRequiredConfiguration(): void
    {
        $config = new OidcClientConfig();

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('missing_oidc_issuer');
        $config->issuer();
    }

    public function testThrowsForMissingAppUrlWhenNeeded(): void
    {
        $this->env('OIDC_ISSUER_URL', 'http://localhost');
        $this->env('OIDC_CLIENT_ID', 'toolz');

        $config = new OidcClientConfig();

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('missing_app_url');
        $config->redirectUri();
    }
}
