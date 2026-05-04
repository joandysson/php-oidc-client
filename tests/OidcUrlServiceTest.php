<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Tests;

use Joandysson\OidcClient\Config\OidcClientConfig;
use Joandysson\OidcClient\Service\OidcUrlService;
use PHPUnit\Framework\TestCase;

final class OidcUrlServiceTest extends TestCase
{
    protected function setUp(): void
    {
        putenv('OIDC_ISSUER_URL=http://localhost');
        putenv('OIDC_CLIENT_ID=toolz');
        putenv('APP_URL=http://localhost:8081');
        putenv('OIDC_REGISTER_PATH=/register');
        putenv('OIDC_FORGOT_PASSWORD_PATH=/forgot-password');
        putenv('OIDC_LOGOUT_PATH=/oauth/logout');
    }

    public function testBuildsRegisterForgotAndLogoutUrls(): void
    {
        $service = new OidcUrlService(new OidcClientConfig());

        self::assertSame('http://localhost/register?client_id=toolz', $service->register());
        self::assertSame('http://localhost/forgot-password', $service->forgotPassword());
        self::assertSame('http://localhost/me/profile', $service->profile());
        self::assertSame(
            'http://localhost/oauth/logout?client_id=toolz&post_logout_redirect_uri=http%3A%2F%2Flocalhost%3A8081%2F',
            $service->providerLogout()
        );
    }

    public function testSanitizesLocalLoginReturnTo(): void
    {
        $service = new OidcUrlService(new OidcClientConfig());

        self::assertSame('/auth/login?return_to=%2Fadmin', $service->localLogin('/admin'));
        self::assertSame('/auth/login?return_to=%2F', $service->localLogin('//evil.test'));
    }

    public function testBuildsProviderReturnToHelpers(): void
    {
        $service = new OidcUrlService(new OidcClientConfig());
        $authorizeUrl = 'http://localhost/oauth/authorize?client_id=toolz&state=abc';

        self::assertSame('/oauth/authorize?client_id=toolz&state=abc', $service->providerPathWithQuery($authorizeUrl));
        $expectedRegisterUrl = 'http://localhost/register?client_id=toolz'
            . '&return_to=%2Foauth%2Fauthorize%3Fclient_id%3Dtoolz%26state%3Dabc';

        self::assertSame($expectedRegisterUrl, $service->withReturnTo(
            $service->register(),
            $service->providerPathWithQuery($authorizeUrl)
        ));
        self::assertNull($service->providerPathWithQuery('not-a-url'));
    }
}
