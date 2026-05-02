<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Support;

class ReturnUrl
{
    public static function sanitize(string $returnTo): string
    {
        $candidate = trim($returnTo);
        if ($candidate === '' || !str_starts_with($candidate, '/')) {
            return '/';
        }

        if (str_starts_with($candidate, '//')) {
            return '/';
        }

        return $candidate;
    }
}
