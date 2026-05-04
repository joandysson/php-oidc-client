<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Service;

use Joandysson\OidcClient\Config\OidcClientConfig;
use Joandysson\OidcClient\Exception\AuthenticationException;
use Joandysson\OidcClient\Support\ReturnUrl;
use Joandysson\OidcClient\ValueObject\OidcCallbackResult;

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
        return $this->handleCallbackResult($code, $state)->returnTo;
    }

    public function handleCallbackResult(?string $code, ?string $state): OidcCallbackResult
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

        $user = [
            'sub' => (string) $userInfo['sub'],
            'email' => (string) ($userInfo['email'] ?? ''),
            'name' => (string) ($userInfo['name'] ?? ($userInfo['email'] ?? '')),
            'issuer' => $this->config->issuer(),
            'client_id' => $this->config->clientId(),
            'access_token' => $accessToken,
            'refresh_token' => (string) ($tokenPayload['refresh_token'] ?? ''),
            'expires_in' => (int) ($tokenPayload['expires_in'] ?? 0),
            'expires_at' => $this->expiresAt($tokenPayload),
            'logged_in_at' => time(),
            'claims' => $userInfo,
        ];

        $this->sessionService->storeUser($user);

        $this->sessionService->clearFlow();

        return new OidcCallbackResult(ReturnUrl::sanitize((string) ($flow['return_to'] ?? '/')), $user);
    }

    public function currentUser(): ?array
    {
        return $this->sessionService->user();
    }

    public function currentUserOrRefresh(int $leewaySeconds = 60): ?array
    {
        return $this->refreshIfNeeded($leewaySeconds);
    }

    public function refresh(): array
    {
        $user = $this->sessionService->user();
        if ($user === null) {
            throw AuthenticationException::missingRefreshToken();
        }

        $refreshToken = (string) ($user['refresh_token'] ?? '');
        if ($refreshToken === '') {
            throw AuthenticationException::missingRefreshToken();
        }

        $form = [
            'grant_type' => 'refresh_token',
            'client_id' => $this->config->clientId(),
            'refresh_token' => $refreshToken,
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

        if ((string) $userInfo['sub'] !== (string) ($user['sub'] ?? '')) {
            throw AuthenticationException::refreshSubjectMismatch();
        }

        $updatedUser = array_merge($user, [
            'email' => (string) ($userInfo['email'] ?? ($user['email'] ?? '')),
            'name' => (string) ($userInfo['name'] ?? ($userInfo['email'] ?? ($user['name'] ?? ''))),
            'access_token' => $accessToken,
            'refresh_token' => (string) ($tokenPayload['refresh_token'] ?? $refreshToken),
            'expires_in' => (int) ($tokenPayload['expires_in'] ?? 0),
            'expires_at' => $this->expiresAt($tokenPayload),
            'refreshed_at' => time(),
            'claims' => $userInfo,
        ]);

        $this->sessionService->updateUser($updatedUser);

        return $updatedUser;
    }

    public function refreshIfNeeded(int $leewaySeconds = 60): ?array
    {
        $user = $this->sessionService->user();
        if ($user === null) {
            return null;
        }

        $refreshToken = (string) ($user['refresh_token'] ?? '');
        if ($refreshToken === '') {
            return $user;
        }

        $expiresAt = (int) ($user['expires_at'] ?? 0);
        if ($expiresAt > 0 && $expiresAt > time() + max(0, $leewaySeconds)) {
            return $user;
        }

        return $this->refresh();
    }

    public function isAuthenticated(): bool
    {
        return $this->sessionService->isAuthenticated();
    }

    public function registerUrl(?string $clientId = null): string
    {
        return $this->urlService->register($clientId);
    }

    public function registerUrlForReturnTo(string $returnTo, ?string $clientId = null): string
    {
        return $this->providerUrlForReturnTo($this->registerUrl($clientId), $returnTo);
    }

    public function forgotPasswordUrl(): string
    {
        return $this->urlService->forgotPassword();
    }

    public function forgotPasswordUrlForReturnTo(string $returnTo): string
    {
        return $this->providerUrlForReturnTo($this->forgotPasswordUrl(), $returnTo);
    }

    public function profileUrlForReturnTo(string $returnTo): string
    {
        return $this->providerUrlForReturnTo($this->urlService->profile(), $returnTo);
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

    private function expiresAt(array $tokenPayload): int
    {
        $expiresIn = (int) ($tokenPayload['expires_in'] ?? 0);

        return $expiresIn > 0 ? time() + $expiresIn : 0;
    }

    private function providerUrlForReturnTo(string $providerUrl, string $returnTo): string
    {
        return $this->urlService->withReturnTo(
            $providerUrl,
            $this->urlService->providerPathWithQuery($this->authorizeUrl($returnTo))
        );
    }
}
