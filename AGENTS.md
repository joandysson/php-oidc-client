# AGENTS

## Objetivo

Esta lib encapsula apenas o lado consumidor de OIDC para projetos PHP.

Ela nao deve carregar:
- views
- regras de negocio do Identity Provider
- regras especificas de um sistema consumidor

Ela deve carregar:
- configuracao do cliente OIDC
- gerenciamento de sessao local
- redirect para authorize
- callback
- troca de code por token
- userinfo
- helpers de URL do Auth Central
- middlewares reutilizaveis

## Regras de manutencao

- manter compatibilidade da API publica sempre que possivel
- preferir composicao a classes monoliticas
- exceptions tipadas em vez de strings soltas no fluxo interno
- nada de acoplamento a framework especifico alem das interfaces minimas ja assumidas
- usar `apply_patch` para edicao manual
- manter ASCII por padrao

## Limites do pacote

- nao implementar cadastro, reset ou convite dentro da lib como regra de negocio
- pode expor helpers de URL para essas telas do Auth Central
- nao adicionar controllers ou views do app consumidor

## Validacao

Antes de fechar alteracoes:
- revisar a API publica da lib
- revisar o README
- revisar `docs/AI_CONTEXT.md`
- revisar `docs/ARCHITECTURE.md`
