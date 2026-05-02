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
  - orquestra login, callback, sessao do usuario e URLs de apoio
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

O app consumidor continua responsavel por:
- controllers
- rotas
- views
- autorizacao de negocio
- logout visual/local do produto
