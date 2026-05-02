<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected array $envKeys = [
        'APP_URL',
        'OIDC_ISSUER_URL',
        'OIDC_HTTP_BASE_URL',
        'OIDC_CLIENT_ID',
        'OIDC_CLIENT_SECRET',
        'OIDC_REDIRECT_URI',
        'OIDC_SCOPES',
        'SESSION_COOKIE_NAME',
        'OIDC_LOGIN_PATH',
        'OIDC_LOCAL_LOGIN_PATH',
        'OIDC_REGISTER_PATH',
        'OIDC_FORGOT_PASSWORD_PATH',
        'OIDC_LOGOUT_PATH',
        'OIDC_POST_LOGOUT_REDIRECT_URI',
        'OIDC_HTTP_TIMEOUT',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ($this->envKeys as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }

        $_SESSION = [];
        $_COOKIE = [];
        $_GET = [];
        $_POST = [];
        $_FILES = [];
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['SERVER_PORT'] = '80';
        unset($_SERVER['HTTPS']);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    protected function env(string $key, string $value): void
    {
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
    }
}
