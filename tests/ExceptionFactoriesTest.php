<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Tests;

use Joandysson\OidcClient\Exception\AuthenticationException;
use Joandysson\OidcClient\Exception\ConfigurationException;
use Joandysson\OidcClient\Exception\OidcClientException;
use Joandysson\OidcClient\Exception\TransportException;

final class ExceptionFactoriesTest extends TestCase
{
    public function testExceptionFactoriesReturnTypedMessages(): void
    {
        self::assertInstanceOf(OidcClientException::class, ConfigurationException::missing('app_url'));
        self::assertSame('missing_app_url', ConfigurationException::missing('app_url')->getMessage());
        self::assertSame('missing_auth_flow', AuthenticationException::missingAuthFlow()->getMessage());
        self::assertSame('missing_authorization_code', AuthenticationException::missingAuthorizationCode()->getMessage());
        self::assertSame('invalid_state', AuthenticationException::invalidState()->getMessage());
        self::assertSame('missing_access_token', AuthenticationException::missingAccessToken()->getMessage());
        self::assertSame('invalid_user_info', AuthenticationException::invalidUserInfo()->getMessage());
        self::assertSame('invalid_token_response', TransportException::invalidTokenResponse()->getMessage());
        self::assertSame('invalid_userinfo_response', TransportException::invalidUserInfoResponse()->getMessage());
        self::assertSame('custom_exchange', TransportException::exchangeFailed('custom_exchange')->getMessage());
        self::assertSame('custom_userinfo', TransportException::userInfoFailed('custom_userinfo')->getMessage());
    }
}
