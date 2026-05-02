<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Tests;

use Joandysson\OidcClient\Support\ReturnUrl;

final class ReturnUrlTest extends TestCase
{
    public function testSanitizesReturnUrl(): void
    {
        self::assertSame('/', ReturnUrl::sanitize(''));
        self::assertSame('/', ReturnUrl::sanitize('dashboard'));
        self::assertSame('/', ReturnUrl::sanitize('//evil.test'));
        self::assertSame('/admin', ReturnUrl::sanitize('/admin'));
        self::assertSame('/oauth/authorize?client_id=toolz', ReturnUrl::sanitize('/oauth/authorize?client_id=toolz'));
    }
}
