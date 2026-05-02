<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Middleware;

use App\Config\Request\Request;
use App\Config\Response\Response;
use Joandysson\OidcClient\Config\OidcClientConfig;

class StartSessionMiddleware
{
    private readonly OidcClientConfig $config;

    public function __construct(
        ?OidcClientConfig $config = null,
    ) {
        $this->config = $config ?? new OidcClientConfig();
    }

    public function __invoke(Request $request): ?Response
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return null;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) === '443');

        session_name($this->config->sessionCookieName());
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        return null;
    }
}
