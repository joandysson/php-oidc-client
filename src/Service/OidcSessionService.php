<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Service;

class OidcSessionService
{
    public const AUTH_SESSION_KEY = 'oidc_auth_flow';
    public const USER_SESSION_KEY = 'oidc_user';

    public function storeFlow(array $flow): void
    {
        $_SESSION[self::AUTH_SESSION_KEY] = $flow;
    }

    public function flow(): ?array
    {
        $flow = $_SESSION[self::AUTH_SESSION_KEY] ?? null;
        return is_array($flow) ? $flow : null;
    }

    public function clearFlow(): void
    {
        unset($_SESSION[self::AUTH_SESSION_KEY]);
    }

    public function storeUser(array $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION[self::USER_SESSION_KEY] = $user;
    }

    public function updateUser(array $user): void
    {
        $_SESSION[self::USER_SESSION_KEY] = $user;
    }

    public function user(): ?array
    {
        $user = $_SESSION[self::USER_SESSION_KEY] ?? null;
        return is_array($user) ? $user : null;
    }

    public function isAuthenticated(): bool
    {
        return $this->user() !== null;
    }

    public function clear(): void
    {
        unset($_SESSION[self::USER_SESSION_KEY], $_SESSION[self::AUTH_SESSION_KEY]);
    }
}
