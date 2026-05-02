<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Service;

use Joandysson\OidcClient\Config\OidcClientConfig;
use Joandysson\OidcClient\Exception\AuthenticationException;
use Joandysson\OidcClient\Support\ReturnUrl;

class OidcAuthService
{
    private readonly OidcClientConfig $config;
    private readonly OidcSessionService $sessionService;
    private readonly OidcHttpService $httpService;
    private readonly OidcUrlService $urlService;

    public function __construct(
        ?OidcClientConfig $config = null,
        ?OidcSessionService $sessionService = null,
        ?OidcHttpService $httpService = null,
        ?OidcUrlService $urlService = null,
    ) {
        $this->config = $config ?? new OidcClientConfig();
        $this->sessionService = $sessionService ?? new OidcSessionService();
        $this->httpService = $httpService ?? new OidcHttpService($this->config);
        $this->urlService = $urlService ?? new OidcUrlService($this->config);
    }

    public function authorizeUrl(string $returnTo = '/'): string
    {
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));
        $codeVerifier = $this->base64UrlEncode(random_bytes(48));
        $codeChallenge = $this->pkceChallenge($codeVerifier);

        $this->sessionService->storeFlow([
            'state' => $state,
            'nonce' => $nonce,
            'code_verifier' => $codeVerifier,
            'return_to' => ReturnUrl::sanitize($returnTo),
            'created_at' => time(),
        ]);

        return $this->urlService->authorize([
            'response_type' => 'code',
            'client_id' => $this->config->clientId(),
            'redirect_uri' => $this->config->redirectUri(),
            'scope' => $this->config->scope(),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);
    }

    public function handleCallback(?string $code, ?string $state): string
    {
        $flow = $this->sessionService->flow();
        if ($flow === null) {
            throw AuthenticationException::missingAuthFlow();
        }

        if ($code === null || $code === '') {
            throw AuthenticationException::missingAuthorizationCode();
        }

        if ($state === null || !hash_equals((string) ($flow['state'] ?? ''), $state)) {
            throw AuthenticationException::invalidState();
        }

        $form = [
            'grant_type' => 'authorization_code',
            'client_id' => $this->config->clientId(),
            'code' => $code,
            'redirect_uri' => $this->config->redirectUri(),
            'code_verifier' => (string) ($flow['code_verifier'] ?? ''),
        ];

        $clientSecret = $this->config->clientSecret();
        if ($clientSecret !== null) {
            $form['client_secret'] = $clientSecret;
        }

        $tokenPayload = $this->httpService->token($form);

        $accessToken = (string) ($tokenPayload['access_token'] ?? '');
        if ($accessToken === '') {
            throw AuthenticationException::missingAccessToken();
        }

        $userInfo = $this->httpService->userInfo($accessToken);
        if (($userInfo['sub'] ?? null) === null) {
            throw AuthenticationException::invalidUserInfo();
        }

        $this->sessionService->storeUser([
            'sub' => (string) $userInfo['sub'],
            'email' => (string) ($userInfo['email'] ?? ''),
            'name' => (string) ($userInfo['name'] ?? ($userInfo['email'] ?? '')),
            'issuer' => $this->config->issuer(),
            'client_id' => $this->config->clientId(),
            'access_token' => $accessToken,
            'refresh_token' => (string) ($tokenPayload['refresh_token'] ?? ''),
            'logged_in_at' => time(),
            'claims' => $userInfo,
        ]);

        $this->sessionService->clearFlow();

        return ReturnUrl::sanitize((string) ($flow['return_to'] ?? '/'));
    }

    public function currentUser(): ?array
    {
        return $this->sessionService->user();
    }

    public function isAuthenticated(): bool
    {
        return $this->sessionService->isAuthenticated();
    }

    public function registerUrl(?string $clientId = null): string
    {
        return $this->urlService->register($clientId);
    }

    public function forgotPasswordUrl(): string
    {
        return $this->urlService->forgotPassword();
    }

    public function providerLogoutUrl(?string $postLogoutRedirectUri = null): string
    {
        return $this->urlService->providerLogout($postLogoutRedirectUri);
    }

    public function logout(): void
    {
        $this->sessionService->clear();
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
