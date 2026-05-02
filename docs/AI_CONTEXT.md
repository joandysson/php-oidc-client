# AI Context

## O que e este pacote

`joandysson/php-oidc-client` e uma mini lib para projetos PHP que consomem um Identity Provider OIDC externo, hoje pensado para integrar com o `auth-central`.

## O que ele resolve

- iniciar o fluxo Authorization Code + PKCE
- manter estado (`state`, `nonce`, `code_verifier`) na sessao local
- trocar authorization code por token
- buscar `userinfo`
- manter o usuario autenticado na sessao do app consumidor
- oferecer middlewares reutilizaveis para sessao e protecao de rotas
- expor URLs auxiliares para cadastro, reset e logout no Auth Central

## O que ele nao resolve

- nao implementa o Identity Provider
- nao autentica senha localmente
- nao cria views
- nao conhece regras de dominio do sistema consumidor
- nao decide permissao de negocio do app consumidor

## Assuncoes do ambiente

- projeto consumidor em PHP 8.2+
- sessao PHP tradicional
- classes `Request` e `Response` do app consumidor
- Auth Central exposto via OIDC
