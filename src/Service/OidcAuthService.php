<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Service;

use GuzzleHttp\Client;
use RuntimeException;

class OidcAuthService
{
    private const AUTH_SESSION_KEY = 'oidc_auth_flow';
    private const USER_SESSION_KEY = 'oidc_user';

    public function authorizeUrl(string $returnTo = '/'): string
    {
        $issuer = $this->issuer();
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));
        $codeVerifier = $this->base64UrlEncode(random_bytes(48));
        $codeChallenge = $this->pkceChallenge($codeVerifier);

        $_SESSION[self::AUTH_SESSION_KEY] = [
            'state' => $state,
            'nonce' => $nonce,
            'code_verifier' => $codeVerifier,
            'return_to' => $returnTo !== '' ? $returnTo : '/',
            'created_at' => time(),
        ];

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'scope' => $this->scope(),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return $issuer . '/oauth/authorize?' . $query;
    }

    public function handleCallback(?string $code, ?string $state): string
    {
        $flow = $_SESSION[self::AUTH_SESSION_KEY] ?? null;
        if (!is_array($flow)) {
            throw new RuntimeException('missing_auth_flow');
        }

        if ($code === null || $code === '') {
            throw new RuntimeException('missing_authorization_code');
        }

        if ($state === null || !hash_equals((string) ($flow['state'] ?? ''), $state)) {
            throw new RuntimeException('invalid_state');
        }

        $tokenPayload = $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'code' => $code,
            'redirect_uri' => $this->redirectUri(),
            'code_verifier' => (string) ($flow['code_verifier'] ?? ''),
        ]);

        $accessToken = (string) ($tokenPayload['access_token'] ?? '');
        if ($accessToken === '') {
            throw new RuntimeException('missing_access_token');
        }

        $userInfo = $this->userInfoRequest($accessToken);
        if (($userInfo['sub'] ?? null) === null) {
            throw new RuntimeException('invalid_user_info');
        }

        $_SESSION[self::USER_SESSION_KEY] = [
            'sub' => (string) $userInfo['sub'],
            'email' => (string) ($userInfo['email'] ?? ''),
            'name' => (string) ($userInfo['name'] ?? ($userInfo['email'] ?? '')),
            'issuer' => $this->issuer(),
            'client_id' => $this->clientId(),
            'access_token' => $accessToken,
            'refresh_token' => (string) ($tokenPayload['refresh_token'] ?? ''),
            'logged_in_at' => time(),
            'claims' => $userInfo,
        ];

        unset($_SESSION[self::AUTH_SESSION_KEY]);

        return (string) ($flow['return_to'] ?? '/');
    }

    public function currentUser(): ?array
    {
        $user = $_SESSION[self::USER_SESSION_KEY] ?? null;
        return is_array($user) ? $user : null;
    }

    public function isAuthenticated(): bool
    {
        return $this->currentUser() !== null;
    }

    public function logout(): void
    {
        unset($_SESSION[self::USER_SESSION_KEY], $_SESSION[self::AUTH_SESSION_KEY]);
    }

    private function tokenRequest(array $form): array
    {
        $response = $this->http()->post('/oauth/token', [
            'form_params' => $form,
            'http_errors' => false,
        ]);

        $payload = json_decode((string) $response->getBody(), true);
        if (!is_array($payload)) {
            throw new RuntimeException('invalid_token_response');
        }

        if ($response->getStatusCode() >= 400) {
            throw new RuntimeException((string) ($payload['error'] ?? 'token_exchange_failed'));
        }

        return $payload;
    }

    private function userInfoRequest(string $accessToken): array
    {
        $response = $this->http()->get('/oauth/userinfo', [
            'headers' => ['Authorization' => 'Bearer ' . $accessToken],
            'http_errors' => false,
        ]);

        $payload = json_decode((string) $response->getBody(), true);
        if (!is_array($payload)) {
            throw new RuntimeException('invalid_userinfo_response');
        }

        if ($response->getStatusCode() >= 400) {
            throw new RuntimeException((string) ($payload['error'] ?? 'userinfo_failed'));
        }

        return $payload;
    }

    private function http(): Client
    {
        return new Client([
            'base_uri' => rtrim($this->backchannelBaseUrl(), '/'),
            'timeout' => 15,
        ]);
    }

    private function issuer(): string
    {
        $issuer = (string) getenv('OIDC_ISSUER_URL');
        if ($issuer === '') {
            throw new RuntimeException('missing_oidc_issuer');
        }

        return rtrim($issuer, '/');
    }

    private function clientId(): string
    {
        $clientId = (string) getenv('OIDC_CLIENT_ID');
        if ($clientId === '') {
            throw new RuntimeException('missing_oidc_client_id');
        }

        return $clientId;
    }

    private function clientSecret(): string
    {
        $secret = (string) getenv('OIDC_CLIENT_SECRET');
        if ($secret === '') {
            throw new RuntimeException('missing_oidc_client_secret');
        }

        return $secret;
    }

    private function backchannelBaseUrl(): string
    {
        $baseUrl = trim((string) getenv('OIDC_HTTP_BASE_URL'));
        if ($baseUrl !== '') {
            return $baseUrl;
        }

        return $this->issuer();
    }

    private function redirectUri(): string
    {
        $redirectUri = (string) getenv('OIDC_REDIRECT_URI');
        if ($redirectUri !== '') {
            return $redirectUri;
        }

        $appUrl = rtrim((string) getenv('APP_URL'), '/');
        if ($appUrl === '') {
            throw new RuntimeException('missing_app_url');
        }

        return $appUrl . '/auth/callback';
    }

    private function scope(): string
    {
        $scope = trim((string) getenv('OIDC_SCOPES'));
        return $scope !== '' ? $scope : 'openid profile email';
    }

    private function pkceChallenge(string $verifier): string
    {
        return $this->base64UrlEncode(hash('sha256', $verifier, true));
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
