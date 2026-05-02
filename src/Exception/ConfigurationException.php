<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Exception;

class ConfigurationException extends OidcClientException
{
    public static function missing(string $key): self
    {
        return new self('missing_' . $key);
    }
}
