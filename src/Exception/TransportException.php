<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Exception;

class TransportException extends OidcClientException
{
    public static function invalidTokenResponse(): self
    {
        return new self('invalid_token_response');
    }

    public static function invalidUserInfoResponse(): self
    {
        return new self('invalid_userinfo_response');
    }

    public static function exchangeFailed(string $error = 'token_exchange_failed'): self
    {
        return new self($error);
    }

    public static function userInfoFailed(string $error = 'userinfo_failed'): self
    {
        return new self($error);
    }
}
