<?php
declare(strict_types=1);

namespace Joandysson\OidcClient\Middleware;

use App\Config\Request\Request;
use App\Config\Response\HttpStatus;
use App\Config\Response\Response;
use Joandysson\OidcClient\Exception\OidcClientException;
use Joandysson\OidcClient\Service\OidcAuthService;
use Joandysson\OidcClient\Service\OidcUrlService;

class RequireOidcAuthMiddleware
{
    private readonly OidcAuthService $authService;
    private readonly OidcUrlService $urlService;

    public function __construct(
        ?OidcAuthService $authService = null,
        ?OidcUrlService $urlService = null,
    ) {
        $this->authService = $authService ?? new OidcAuthService();
        $this->urlService = $urlService ?? new OidcUrlService();
    }

    public function __invoke(Request $request): ?Response
    {
        if ($request->method() === 'OPTIONS') {
            return null;
        }

        if ($this->hasAuthenticatedSession()) {
            return null;
        }

        $path = $request->path();
        $returnTo = $_SERVER['REQUEST_URI'] ?? $path;
        $loginUrl = $this->urlService->localLogin((string) $returnTo);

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

    private function hasAuthenticatedSession(): bool
    {
        if (!$this->authService->isAuthenticated()) {
            return false;
        }

        try {
            return $this->authService->refreshIfNeeded() !== null;
        } catch (OidcClientException) {
            $this->authService->logout();

            return false;
        }
    }
}
