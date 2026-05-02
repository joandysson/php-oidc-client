<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Middleware;

use App\Config\Request\Request;
use App\Config\Response\Response;

class StartSessionMiddleware
{
    public function __invoke(Request $request): ?Response
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return null;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) === '443');

        session_name((string) (getenv('SESSION_COOKIE_NAME') ?: 'devot_session'));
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
