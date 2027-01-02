---
title: Configuration
description: Every key of config/forge-test-branches.php, its variable and its default value.
---

# Configuration

Every key lives in `config/forge-test-branches.php`. Those with a variable can be set in the `.env` or in the pipeline, without changing the file.

## Forge

| Key | Variable | Default |
| --- | --- | --- |
| `forge_api_token` | `FORGE_API_TOKEN` | Required |
| `organization` | `FORGE_ORGANIZATION` | Required |
| `server_id` | `FORGE_SERVER_ID` | Required |

See [Forge setup](../forge-setup.md).

## Domain

| Key | Variable | Default |
| --- | --- | --- |
| `domain.base` | `FORGE_REVIEW_DOMAIN` | Required |
| `domain.pattern` | | `{branch}.{base}` |

The pattern must contain `{branch}`; without it, the package can't list the environments. For `app-{branch}.{base}`, the branch `feat/login` goes to `app-feat-login.review.example.com`.

## Repository

| Key | Variable | Default |
| --- | --- | --- |
| `git.provider` | `FORGE_GIT_PROVIDER` | `gitlab` (also `github` and `bitbucket`) |
| `git.repository` | `FORGE_GIT_REPOSITORY` | `CI_PROJECT_PATH`, which GitLab CI sets |

The repository has the format `user/repository`.

## Branches

| Key | Default |
| --- | --- |
| `branch.patterns` | `['*']` |

Only branches that match one of the patterns get an environment from the `create` command:

```php
'branch' => [
    'patterns' => ['feat/*', 'fix/*'],
],
```

## Database

| Key | Variable | Default |
| --- | --- | --- |
| `database.prefix` | `FORGE_DB_PREFIX` | `review_` |

The prefix also goes in the name of the user. Keep it short: both are limited to [32 characters](./how-it-works.md#names).

:::warning
Changing the domain or the prefix hides the environments that already exist, because they are found by name. Destroy them before the change.
:::

## Site

| Key | Variable | Default |
| --- | --- | --- |
| `site.php_version` | `FORGE_PHP_VERSION` | `php84` |
| `site.project_type` | `FORGE_PROJECT_TYPE` | `php` |
| `site.directory` | `FORGE_WEB_DIRECTORY` | `/public` |
| `site.isolated` | `FORGE_ISOLATED` | `false` |
| `site.zero_downtime_deployments` | `FORGE_ZERO_DOWNTIME_DEPLOYMENTS` | `false` |

- **`project_type`** accepts `laravel`, `php`, `symfony`, `statamic`, `wordpress`, `phpmyadmin`, `nextjs`, `nuxtjs`, `static-html`, `other` and `custom`.
- **`isolated`** runs the site under a user of its own on the server.
- **`zero_downtime_deployments`** needs a [deploy script of yours](../guides/deploy-script.md#your-own-script), with the `$CREATE_RELEASE()` and `$ACTIVATE_RELEASE()` macros of Forge.

## Deploy

| Key | Variable | Default |
| --- | --- | --- |
| `deploy.script` | | `null`, the default script |
| `deploy.quick_deploy` | | `true` |
| `deploy.seed` | `FORGE_SEED` | `false` |
| `deploy.seed_class` | `FORGE_SEED_CLASS` | `null`, `DatabaseSeeder` |

See [Deploy script and seeders](../guides/deploy-script.md).

## SSL

| Key | Variable | Default |
| --- | --- | --- |
| `ssl.enabled` | `FORGE_SSL_ENABLED` | `true` |
| `ssl.verification_method` | `FORGE_SSL_VERIFICATION_METHOD` | `http-01` (or `dns-01`) |
| `ssl.key_type` | `FORGE_SSL_KEY_TYPE` | `ecdsa` (or `rsa`) |

`http-01` needs nothing else. `dns-01` needs a CNAME record that Forge asks for, and the package doesn't create it.

## Webhook

| Key | Variable | Default |
| --- | --- | --- |
| `webhook.enabled` | `FORGE_WEBHOOK_ENABLED` | `true` |
| `webhook.secret` | `FORGE_WEBHOOK_SECRET` | `null`, which refuses every call |
| `webhook.path` | | `forge-test-branches/webhook` |

See [Webhook](../guides/cleanup.md#webhook).

## Variables of the environment

| Key | Default |
| --- | --- |
| `env_variables` | `[]` |
| `composer_auth` | `[]` |

See [Environment variables](../guides/environment-variables.md) and [Private Composer packages](../guides/private-packages.md).

## Logs

| Key | Variable | Default |
| --- | --- | --- |
| `logging.enabled` | `FORGE_LOG_ENABLED` | `true` |
| `logging.level` | `FORGE_LOG_LEVEL` | `debug` |
| `logging.channel` | | `forge-test-branches` |
| `logging.driver` | | `daily` |
| `logging.path` | | `storage/logs/forge-test-branches.log` |
| `logging.days` | | `14` |

The package writes to a channel of its own. `FORGE_LOG_ENABLED=false` silences only the `info` and `debug` messages: errors and warnings are always written.
