<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Service;

use GuzzleHttp\Client;
use Joandysson\OidcClient\Config\OidcClientConfig;
use Joandysson\OidcClient\Exception\TransportException;

class OidcHttpService
{
    public function __construct(
        private readonly OidcClientConfig $config = new OidcClientConfig(),
        private ?Client $client = null,
    ) {
    }

    public function token(array $form): array
    {
        $response = $this->client()->post('/oauth/token', [
            'form_params' => $form,
            'http_errors' => false,
        ]);

        $payload = json_decode((string) $response->getBody(), true);
        if (!is_array($payload)) {
            throw TransportException::invalidTokenResponse();
        }

        if ($response->getStatusCode() >= 400) {
            throw TransportException::exchangeFailed((string) ($payload['error'] ?? 'token_exchange_failed'));
        }

        return $payload;
    }

    public function userInfo(string $accessToken): array
    {
        $response = $this->client()->get('/oauth/userinfo', [
            'headers' => ['Authorization' => 'Bearer ' . $accessToken],
            'http_errors' => false,
        ]);

        $payload = json_decode((string) $response->getBody(), true);
        if (!is_array($payload)) {
            throw TransportException::invalidUserInfoResponse();
        }

        if ($response->getStatusCode() >= 400) {
            throw TransportException::userInfoFailed((string) ($payload['error'] ?? 'userinfo_failed'));
        }

        return $payload;
    }

    private function client(): Client
    {
        if ($this->client === null) {
            $this->client = new Client([
                'base_uri' => rtrim($this->config->backchannelBaseUrl(), '/'),
                'timeout' => $this->config->timeout(),
            ]);
        }

        return $this->client;
    }
}
