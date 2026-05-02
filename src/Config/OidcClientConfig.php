<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Config;

use Joandysson\OidcClient\Exception\ConfigurationException;

class OidcClientConfig
{
    public function issuer(): string
    {
        return $this->required('OIDC_ISSUER_URL', 'oidc_issuer');
    }

    public function backchannelBaseUrl(): string
    {
        $baseUrl = trim($this->env('OIDC_HTTP_BASE_URL'));
        return $baseUrl !== '' ? rtrim($baseUrl, '/') : $this->issuer();
    }

    public function clientId(): string
    {
        return $this->required('OIDC_CLIENT_ID', 'oidc_client_id');
    }

    public function clientSecret(): ?string
    {
        $secret = trim($this->env('OIDC_CLIENT_SECRET'));
        return $secret !== '' ? $secret : null;
    }

    public function redirectUri(): string
    {
        $redirectUri = trim($this->env('OIDC_REDIRECT_URI'));
        if ($redirectUri !== '') {
            return $redirectUri;
        }

        return $this->appUrl() . '/auth/callback';
    }

    public function scope(): string
    {
        $scope = trim($this->env('OIDC_SCOPES'));
        return $scope !== '' ? $scope : 'openid profile email';
    }

    public function sessionCookieName(): string
    {
        $cookieName = trim($this->env('SESSION_COOKIE_NAME'));
        return $cookieName !== '' ? $cookieName : 'oidc_session';
    }

    public function loginPath(): string
    {
        return $this->path('OIDC_LOGIN_PATH', '/login');
    }

    public function localLoginPath(): string
    {
        return $this->path('OIDC_LOCAL_LOGIN_PATH', '/auth/login');
    }

    public function registerPath(): string
    {
        return $this->path('OIDC_REGISTER_PATH', '/register');
    }

    public function forgotPasswordPath(): string
    {
        return $this->path('OIDC_FORGOT_PASSWORD_PATH', '/forgot-password');
    }

    public function logoutPath(): string
    {
        return $this->path('OIDC_LOGOUT_PATH', '/oauth/logout');
    }

    public function postLogoutRedirectUri(): string
    {
        $redirectUri = trim($this->env('OIDC_POST_LOGOUT_REDIRECT_URI'));
        return $redirectUri !== '' ? $redirectUri : $this->appUrl() . '/';
    }

    public function timeout(): int
    {
        $timeout = (int) $this->env('OIDC_HTTP_TIMEOUT');
        return $timeout > 0 ? $timeout : 15;
    }

    private function appUrl(): string
    {
        $appUrl = trim($this->env('APP_URL'));
        if ($appUrl === '') {
            throw ConfigurationException::missing('app_url');
        }

        return rtrim($appUrl, '/');
    }

    private function path(string $key, string $default): string
    {
        $path = trim($this->env($key));
        if ($path === '') {
            return $default;
        }

        return str_starts_with($path, '/') ? $path : '/' . $path;
    }

    private function required(string $key, string $errorKey): string
    {
        $value = trim($this->env($key));
        if ($value === '') {
            throw ConfigurationException::missing($errorKey);
        }

        return rtrim($value, '/');
    }

    private function env(string $key): string
    {
        $value = getenv($key);
        return is_string($value) ? $value : '';
    }
}
