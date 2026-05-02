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

    private function withQuery(string $url, array $query): string
    {
        $query = array_filter($query, static fn (mixed $value): bool => $value !== null && $value !== '');
        if ($query === []) {
            return $url;
        }

        return $url . '?' . http_build_query($query);
    }
}
