# php-oidc-client

Mini lib para integrar login OIDC em projetos PHP no mesmo estilo de scaffold usado pelo `devot-api`.

Package Composer:

```text
joandysson/php-oidc-client
```

Licenca:

```text
MIT
```

## O que a lib entrega

- `Joandysson\OidcClient\Service\OidcAuthService`
- `Joandysson\OidcClient\Middleware\StartSessionMiddleware`
- `Joandysson\OidcClient\Middleware\RequireOidcAuthMiddleware`

## O que fica no app consumidor

- controller de login, callback e logout
- views de erro e logout
- rotas do app
- UI do sistema

## Variaveis esperadas

```env
APP_URL=http://localhost:8081
OIDC_ISSUER_URL=http://localhost
OIDC_HTTP_BASE_URL=http://host.docker.internal
OIDC_CLIENT_ID=toolz
OIDC_CLIENT_SECRET=toolz
OIDC_REDIRECT_URI=http://localhost:8081/auth/callback
OIDC_SCOPES="openid profile email"
SESSION_COOKIE_NAME=devot_session
```

## Instalacao local

Exemplo com `path repository`:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "../php-oidc-client",
      "options": {
        "symlink": true
      }
    }
  ],
  "require": {
    "joandysson/php-oidc-client": "@dev"
  }
}
```

## Integracao minima

1. Adicione a lib via composer path repository.
2. Registre `Joandysson\\OidcClient\\Middleware\\StartSessionMiddleware` no middleware global.
3. Proteja web/admin e writes com `Joandysson\\OidcClient\\Middleware\\RequireOidcAuthMiddleware`.
4. No seu controller, use `Joandysson\\OidcClient\\Service\\OidcAuthService` para:
   - gerar a URL de authorize
   - trocar `code` por token
   - carregar `userinfo`
   - manter a sessao local
   - limpar a sessao no logout

## Assuncoes

- o projeto consumidor fornece `App\\Config\\Request\\Request`
- o projeto consumidor fornece `App\\Config\\Response\\Response`
- o projeto consumidor usa sessao PHP padrao
