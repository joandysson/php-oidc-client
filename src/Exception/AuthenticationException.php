<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Exception;

class AuthenticationException extends OidcClientException
{
    public static function missingAuthFlow(): self
    {
        return new self('missing_auth_flow');
    }

    public static function missingAuthorizationCode(): self
    {
        return new self('missing_authorization_code');
    }

    public static function invalidState(): self
    {
        return new self('invalid_state');
    }

    public static function missingAccessToken(): self
    {
        return new self('missing_access_token');
    }

    public static function invalidUserInfo(): self
    {
        return new self('invalid_user_info');
    }

    public static function missingRefreshToken(): self
    {
        return new self('missing_refresh_token');
    }

    public static function refreshSubjectMismatch(): self
    {
        return new self('refresh_subject_mismatch');
    }
}
