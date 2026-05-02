<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Joandysson\OidcClient\Config\OidcClientConfig;
use Joandysson\OidcClient\Exception\TransportException;
use Joandysson\OidcClient\Service\OidcHttpService;

final class OidcHttpServiceTest extends TestCase
{
    private function serviceWithResponses(Response ...$responses): OidcHttpService
    {
        $this->env('OIDC_ISSUER_URL', 'http://localhost');
        $config = new OidcClientConfig();
        $client = new Client([
            'handler' => HandlerStack::create(new MockHandler($responses)),
            'base_uri' => 'http://localhost',
        ]);

        return new OidcHttpService($config, $client);
    }

    public function testTokenAndUserInfoSuccess(): void
    {
        $service = $this->serviceWithResponses(
            new Response(200, [], json_encode(['access_token' => 'abc', 'refresh_token' => 'def'])),
            new Response(200, [], json_encode(['sub' => '1', 'email' => 'user@example.com']))
        );

        self::assertSame('abc', $service->token(['grant_type' => 'authorization_code'])['access_token']);
        self::assertSame('1', $service->userInfo('abc')['sub']);
    }

    public function testTokenFailures(): void
    {
        $service = $this->serviceWithResponses(new Response(200, [], 'invalid'));

        try {
            $service->token([]);
            self::fail('Expected exception');
        } catch (TransportException $exception) {
            self::assertSame('invalid_token_response', $exception->getMessage());
        }

        $service = $this->serviceWithResponses(new Response(400, [], json_encode(['error' => 'invalid_grant'])));

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('invalid_grant');
        $service->token([]);
    }

    public function testUserInfoFailures(): void
    {
        $service = $this->serviceWithResponses(new Response(200, [], 'invalid'));

        try {
            $service->userInfo('token');
            self::fail('Expected exception');
        } catch (TransportException $exception) {
            self::assertSame('invalid_userinfo_response', $exception->getMessage());
        }

        $service = $this->serviceWithResponses(new Response(401, [], json_encode(['error' => 'invalid_token'])));

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('invalid_token');
        $service->userInfo('token');
    }
}
