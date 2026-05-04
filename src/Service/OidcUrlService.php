<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Service;

use Joandysson\OidcClient\Config\OidcClientConfig;
use Joandysson\OidcClient\Support\ReturnUrl;

class OidcUrlService
{
    public function __construct(
        private readonly OidcClientConfig $config = new OidcClientConfig(),
    ) {
    }

    public function authorize(array $params): string
    {
        return $this->config->issuer() . '/oauth/authorize?' . http_build_query($params);
    }

    public function register(?string $clientId = null): string
    {
        $query = [];
        $effectiveClientId = $clientId !== null && $clientId !== '' ? $clientId : $this->config->clientId();
        if ($effectiveClientId !== '') {
            $query['client_id'] = $effectiveClientId;
        }

        return $this->withQuery($this->config->issuer() . $this->config->registerPath(), $query);
    }

    public function forgotPassword(): string
    {
        return $this->config->issuer() . $this->config->forgotPasswordPath();
    }

    public function profile(): string
    {
        return $this->config->issuer() . '/me/profile';
    }

    public function providerLogout(?string $postLogoutRedirectUri = null): string
    {
        return $this->withQuery($this->config->issuer() . $this->config->logoutPath(), [
            'client_id' => $this->config->clientId(),
            'post_logout_redirect_uri' => $postLogoutRedirectUri !== null && $postLogoutRedirectUri !== ''
                ? $postLogoutRedirectUri
                : $this->config->postLogoutRedirectUri(),
        ]);
    }

    public function localLogin(string $returnTo = '/'): string
    {
        return $this->withQuery($this->config->localLoginPath(), ['return_to' => ReturnUrl::sanitize($returnTo)]);
    }

    public function providerPathWithQuery(string $url): ?string
    {
        $parts = parse_url($url);
        $path = is_array($parts) ? ($parts['path'] ?? null) : null;
        $query = is_array($parts) ? ($parts['query'] ?? null) : null;

        if (!is_string($path) || $path === '' || !str_starts_with($path, '/')) {
            return null;
        }

        return $path . (is_string($query) && $query !== '' ? '?' . $query : '');
    }

    public function withReturnTo(string $url, ?string $returnTo): string
    {
        if ($returnTo === null || $returnTo === '') {
            return $url;
        }

        return $this->withQuery($url, ['return_to' => $returnTo]);
    }

    private function withQuery(string $url, array $query): string
    {
        $query = array_filter($query, static fn (mixed $value): bool => $value !== null && $value !== '');
        if ($query === []) {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
    }
}
