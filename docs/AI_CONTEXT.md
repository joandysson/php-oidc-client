# AI Context

## O que e este pacote

`joandysson/php-oidc-client` e uma mini lib para projetos PHP que consomem um Identity Provider OIDC externo, hoje pensado para integrar com o `auth-central`.

## O que ele resolve

- iniciar o fluxo Authorization Code + PKCE
- manter estado (`state`, `nonce`, `code_verifier`) na sessao local
- trocar authorization code por token
- buscar `userinfo`
- manter o usuario autenticado na sessao do app consumidor
- renovar `access_token` usando `refresh_token` quando o token estiver vencido ou perto de vencer
- oferecer middlewares reutilizaveis para sessao e protecao de rotas
- expor URLs auxiliares para cadastro, reset e logout no Auth Central

## O que ele nao resolve

- nao implementa o Identity Provider
- nao autentica senha localmente
- nao cria views
- nao conhece regras de dominio do sistema consumidor
- nao decide permissao de negocio do app consumidor

## Refresh token

- `OidcAuthService::refresh()` forca renovacao via `grant_type=refresh_token`.
- `OidcAuthService::refreshIfNeeded()` so renova quando `expires_at` estiver ausente, vencido ou dentro da janela
  de leeway.
- O middleware `RequireOidcAuthMiddleware` chama `refreshIfNeeded()` antes de liberar rotas protegidas e limpa a
  sessao local se o refresh falhar.
- A lib valida que o `sub` retornado no userinfo depois do refresh continua igual ao usuario da sessao.
- `currentUserOrRefresh()` e o atalho recomendado para consumidores que precisam ler o usuario atual fora do
  middleware.

## URLs de retorno

- `handleCallback()` permanece compativel e retorna apenas `return_to`.
- `handleCallbackResult()` retorna `OidcCallbackResult` com `returnTo`, `user`, tokens e claims.
- Helpers como `registerUrlForReturnTo()` e `profileUrlForReturnTo()` usam `authorizeUrl()` internamente para criar
  `state` e PKCE reais antes de montar o `return_to` usado pelo Auth Central.

## Assuncoes do ambiente

- projeto consumidor em PHP 8.2+
- sessao PHP tradicional
- classes `Request` e `Response` do app consumidor
- Auth Central exposto via OIDC
