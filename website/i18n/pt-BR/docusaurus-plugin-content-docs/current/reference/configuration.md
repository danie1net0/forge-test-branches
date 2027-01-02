---
title: Configuração
description: Cada chave do config/forge-test-branches.php, a variável dela e o valor padrão.
---

# Configuração

Todas as chaves ficam em `config/forge-test-branches.php`. As que têm variável podem ser definidas no `.env` ou no pipeline, sem alterar o arquivo.

## Forge

| Chave | Variável | Padrão |
| --- | --- | --- |
| `forge_api_token` | `FORGE_API_TOKEN` | Obrigatória |
| `organization` | `FORGE_ORGANIZATION` | Obrigatória |
| `server_id` | `FORGE_SERVER_ID` | Obrigatória |

Veja [Configuração do Forge](../forge-setup.md).

## Domínio {/* #domain */}

| Chave | Variável | Padrão |
| --- | --- | --- |
| `domain.base` | `FORGE_REVIEW_DOMAIN` | Obrigatória |
| `domain.pattern` | | `{branch}.{base}` |

O padrão do domínio precisa conter `{branch}`; sem ele, o pacote não consegue listar os ambientes. Com `app-{branch}.{base}`, o branch `feat/login` vai para `app-feat-login.review.example.com`.

## Repositório {/* #repository */}

| Chave | Variável | Padrão |
| --- | --- | --- |
| `git.provider` | `FORGE_GIT_PROVIDER` | `gitlab` (também `github` e `bitbucket`) |
| `git.repository` | `FORGE_GIT_REPOSITORY` | `CI_PROJECT_PATH`, que o GitLab CI define |

O repositório tem o formato `usuario/repositorio`.

## Branches

| Chave | Padrão |
| --- | --- |
| `branch.patterns` | `['*']` |

Só os branches que correspondem a um dos padrões recebem ambiente pelo comando `create`:

```php
'branch' => [
    'patterns' => ['feat/*', 'fix/*'],
],
```

## Banco de dados {/* #database */}

| Chave | Variável | Padrão |
| --- | --- | --- |
| `database.prefix` | `FORGE_DB_PREFIX` | `review_` |

O prefixo também entra no nome do usuário. Mantenha-o curto: os dois nomes têm o limite de [32 caracteres](./how-it-works.md#names).

:::warning[Atenção]
Mudar o domínio ou o prefixo esconde os ambientes que já existem, porque eles são encontrados pelo nome. Destrua-os antes da mudança.
:::

## Site

| Chave | Variável | Padrão |
| --- | --- | --- |
| `site.php_version` | `FORGE_PHP_VERSION` | `php84` |
| `site.project_type` | `FORGE_PROJECT_TYPE` | `php` |
| `site.directory` | `FORGE_WEB_DIRECTORY` | `/public` |
| `site.isolated` | `FORGE_ISOLATED` | `false` |
| `site.zero_downtime_deployments` | `FORGE_ZERO_DOWNTIME_DEPLOYMENTS` | `false` |

- **`project_type`** aceita `laravel`, `php`, `symfony`, `statamic`, `wordpress`, `phpmyadmin`, `nextjs`, `nuxtjs`, `static-html`, `other` e `custom`.
- **`isolated`** roda o site com um usuário próprio no servidor.
- **`zero_downtime_deployments`** precisa de um [script de deploy seu](../guides/deploy-script.md#your-own-script), com as macros `$CREATE_RELEASE()` e `$ACTIVATE_RELEASE()` do Forge.

## Deploy

| Chave | Variável | Padrão |
| --- | --- | --- |
| `deploy.script` | | `null`, o script padrão |
| `deploy.quick_deploy` | | `true` |
| `deploy.seed` | `FORGE_SEED` | `false` |
| `deploy.seed_class` | `FORGE_SEED_CLASS` | `null`, o `DatabaseSeeder` |

Veja [Script de deploy e seeders](../guides/deploy-script.md).

## SSL

| Chave | Variável | Padrão |
| --- | --- | --- |
| `ssl.enabled` | `FORGE_SSL_ENABLED` | `true` |
| `ssl.verification_method` | `FORGE_SSL_VERIFICATION_METHOD` | `http-01` (ou `dns-01`) |
| `ssl.key_type` | `FORGE_SSL_KEY_TYPE` | `ecdsa` (ou `rsa`) |

O `http-01` não precisa de mais nada. O `dns-01` precisa de um registro CNAME que o Forge pede, e o pacote não o cria.

## Webhook

| Chave | Variável | Padrão |
| --- | --- | --- |
| `webhook.enabled` | `FORGE_WEBHOOK_ENABLED` | `true` |
| `webhook.secret` | `FORGE_WEBHOOK_SECRET` | `null`, que recusa toda chamada |
| `webhook.path` | | `forge-test-branches/webhook` |

Veja [Webhook](../guides/cleanup.md#webhook).

## Variáveis do ambiente {/* #variables-of-the-environment */}

| Chave | Padrão |
| --- | --- |
| `env_variables` | `[]` |
| `composer_auth` | `[]` |

Veja [Variáveis de ambiente](../guides/environment-variables.md) e [Pacotes privados do Composer](../guides/private-packages.md).

## Logs

| Chave | Variável | Padrão |
| --- | --- | --- |
| `logging.enabled` | `FORGE_LOG_ENABLED` | `true` |
| `logging.level` | `FORGE_LOG_LEVEL` | `debug` |
| `logging.channel` | | `forge-test-branches` |
| `logging.driver` | | `daily` |
| `logging.path` | | `storage/logs/forge-test-branches.log` |
| `logging.days` | | `14` |

O pacote escreve em um canal próprio. `FORGE_LOG_ENABLED=false` silencia só as mensagens `info` e `debug`: erros e avisos são sempre gravados.
