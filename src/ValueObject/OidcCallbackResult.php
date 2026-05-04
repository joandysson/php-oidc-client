<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\ValueObject;

final readonly class OidcCallbackResult
{
    /**
     * @param array<string, mixed> $user
     */
    public function __construct(
        public string $returnTo,
        public array $user,
    ) {
    }

    public function accessToken(): string
    {
        return (string) ($this->user['access_token'] ?? '');
    }

    public function refreshToken(): string
    {
        return (string) ($this->user['refresh_token'] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    public function claims(): array
    {
        $claims = $this->user['claims'] ?? [];

        return is_array($claims) ? $claims : [];
    }
}
