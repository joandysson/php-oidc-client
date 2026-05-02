<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Middleware;

use App\Config\Request\Request;
use App\Config\Response\HttpStatus;
use App\Config\Response\Response;
use Joandysson\OidcClient\Service\OidcAuthService;

class RequireOidcAuthMiddleware
{
    public function __invoke(Request $request): ?Response
    {
        if ($request->method() === 'OPTIONS') {
            return null;
        }

        $auth = new OidcAuthService();
        if ($auth->isAuthenticated()) {
            return null;
        }

        $path = $request->path();
        $returnTo = $_SERVER['REQUEST_URI'] ?? $path;
        $loginUrl = '/auth/login?return_to=' . urlencode($returnTo);

        if ($path === '/api/v1/docs') {
            return (new Response())
                ->setStatus(HttpStatus::FOUND)
                ->addHeader('Location', $loginUrl);
        }

        if (str_starts_with($path, '/api/')) {
            return (new Response())->json([
                'error' => 'unauthenticated',
                'login_url' => $loginUrl,
            ], HttpStatus::UNAUTHORIZED);
        }

        return (new Response())
            ->setStatus(HttpStatus::FOUND)
            ->addHeader('Location', $loginUrl);
    }
}
