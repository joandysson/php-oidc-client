<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Tests;

use Joandysson\OidcClient\Service\OidcSessionService;

final class OidcSessionServiceTest extends TestCase
{
    public function testStoresReadsAndClearsFlowAndUser(): void
    {
        $service = new OidcSessionService();
        $service->storeFlow(['state' => 'abc']);

        self::assertSame(['state' => 'abc'], $service->flow());

        $service->storeUser(['sub' => '1', 'email' => 'user@example.com']);

        self::assertTrue($service->isAuthenticated());
        self::assertSame('1', $service->user()['sub']);

        $service->updateUser(['sub' => '2', 'email' => 'updated@example.com']);
        self::assertSame('2', $service->user()['sub']);
        self::assertSame('updated@example.com', $service->user()['email']);

        $service->clearFlow();
        self::assertNull($service->flow());

        $service->clear();
        self::assertNull($service->user());
        self::assertFalse($service->isAuthenticated());
    }

    public function testStoreUserRegeneratesSessionWhenActive(): void
    {
        session_start();
        $before = session_id();

        $service = new OidcSessionService();
        $service->storeUser(['sub' => '9']);

        self::assertNotSame('', session_id());
        self::assertNotSame($before, session_id());
        self::assertSame('9', $_SESSION[OidcSessionService::USER_SESSION_KEY]['sub']);

        session_write_close();
    }
}
