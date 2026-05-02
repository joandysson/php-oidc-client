<?php
declare(strict_types=1);

namespace {
    require_once __DIR__ . '/../vendor/autoload.php';
}

namespace App\Config\Request {
    if (!class_exists(Request::class)) {
        class Request
        {
            public function __construct(
                private readonly string $method = 'GET',
                private readonly string $path = '/',
            ) {
            }

            public function method(): string
            {
                return $this->method;
            }

            public function path(): string
            {
                return $this->path;
            }
        }
    }
}

namespace App\Config\Response {
    if (!class_exists(HttpStatus::class)) {
        class HttpStatus
        {
            public const FOUND = 302;
            public const UNAUTHORIZED = 401;
        }
    }

    if (!class_exists(Response::class)) {
        class Response
        {
            private int $status = 200;
            private array $headers = [];
            private mixed $json = null;

            public function setStatus(int $status): self
            {
                $this->status = $status;
                return $this;
            }

            public function addHeader(string $key, string $value): self
            {
                $this->headers[$key] = $value;
                return $this;
            }

            public function json(array $payload, int $status): self
            {
                $this->json = $payload;
                $this->status = $status;
                return $this;
            }

            public function getStatus(): int
            {
                return $this->status;
            }

            public function getHeaders(): array
            {
                return $this->headers;
            }

            public function getJson(): mixed
            {
                return $this->json;
            }
        }
    }
}
