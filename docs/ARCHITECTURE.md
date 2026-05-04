# Architecture

## Visao geral

O pacote foi dividido em camadas pequenas para evitar concentrar configuracao, HTTP, sessao e montagem de URLs em uma unica classe.

## Camadas

### `Config`

- `OidcClientConfig`
- centraliza leitura das variaveis de ambiente
- define defaults tecnicos do cliente

### `Service`

- `OidcAuthService`
  - orquestra login, callback, refresh token, sessao do usuario e URLs de apoio
- `OidcSessionService`
  - encapsula estado de sessao do fluxo e do usuario autenticado
- `OidcHttpService`
  - executa chamadas HTTP para `/oauth/token` e `/oauth/userinfo`
- `OidcUrlService`
  - monta URLs do Auth Central para authorize, register, forgot-password e logout

### `Middleware`

- `StartSessionMiddleware`
  - inicia a sessao com cookie seguro
- `RequireOidcAuthMiddleware`
  - protege rotas HTML e API usando a sessao local
  - chama `refreshIfNeeded()` antes de liberar rotas protegidas

### `Exception`

- `OidcClientException`
- `ConfigurationException`
- `AuthenticationException`
- `TransportException`

As excecoes servem para separar:
- erro de configuracao
- erro de autenticacao/fluxo
- erro de transporte/contrato HTTP

## Fronteira do pacote

O pacote termina no ponto em que o usuario autenticado ja foi materializado na sessao do app consumidor.

## Renovacao de token

1. O callback salva `access_token`, `refresh_token`, `expires_in` e `expires_at` na sessao local.
2. `refreshIfNeeded()` verifica `expires_at` com uma margem de seguranca e evita renovar a cada request.
3. Quando necessario, `refresh()` chama `/oauth/token` com `grant_type=refresh_token`.
4. A lib busca novamente `/oauth/userinfo` com o novo access token.
5. Se o `sub` mudar, a renovacao e rejeitada.
6. A sessao local e atualizada com o novo token bundle e claims.
7. Se o middleware nao conseguir renovar, ele limpa a sessao e deixa o fluxo voltar ao login.

## Callback e retorno ao consumidor

- `handleCallback()` preserva a API antiga e retorna somente o path de retorno.
- `handleCallbackResult()` retorna um objeto com `returnTo`, usuario materializado, access token, refresh token e
  claims.
- Helpers de URLs com retorno ficam em `OidcAuthService`, nao apenas em `OidcUrlService`, porque precisam chamar
  `authorizeUrl()` para registrar `state`, `nonce` e `code_verifier` reais na sessao antes de enviar o usuario para
  cadastro, recuperacao ou perfil no Auth Central.

O app consumidor continua responsavel por:
- controllers
- rotas
- views
- autorizacao de negocio
- logout visual/local do produto
