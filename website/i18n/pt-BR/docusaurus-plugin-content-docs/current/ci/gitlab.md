---
title: GitLab CI
description: Jobs que criam, publicam e removem o ambiente de cada merge request.
---

# GitLab CI

O instalador pode escrever estes jobs por você, mantendo o que o seu `.gitlab-ci.yml` já tem:

```bash
php artisan forge-test-branches:install
```

## Os jobs {/* #the-jobs */}

```yaml title=".gitlab-ci.yml"
stages:
  - review

review_app:
  stage: review
  image: php:8.4-cli
  before_script:
    - apt-get update && apt-get install -y git unzip
    - curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
    - composer install --no-interaction --prefer-dist
  script:
    - php artisan forge-test-branches:create --branch=$CI_COMMIT_REF_NAME
    - php artisan forge-test-branches:deploy --branch=$CI_COMMIT_REF_NAME
  environment:
    name: review/$CI_COMMIT_REF_SLUG
    url: https://$CI_COMMIT_REF_SLUG.review.example.com
    on_stop: stop_review
  rules:
    - if: $CI_MERGE_REQUEST_ID
      when: manual
      allow_failure: true

stop_review:
  stage: review
  image: php:8.4-cli
  before_script:
    - apt-get update && apt-get install -y git unzip
    - curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
    - composer install --no-interaction --prefer-dist
  script:
    - php artisan forge-test-branches:destroy --branch=$CI_COMMIT_REF_NAME
  environment:
    name: review/$CI_COMMIT_REF_SLUG
    action: stop
  rules:
    - if: $CI_MERGE_REQUEST_ID
      when: manual
      allow_failure: true
```

O `review_app` é manual: quem quer o ambiente o inicia pelo merge request. Ele pode rodar de novo sem problema, porque o `create` encontra o ambiente e só o `deploy` age.

O `on_stop` diz ao GitLab para rodar o `stop_review` quando o merge request recebe o merge ou é fechado. O [webhook](../guides/cleanup.md#webhook) cobre os casos em que esse job não roda.

## Variáveis {/* #variables */}

Em **Settings > CI/CD > Variables**, acrescente:

| Variável | Observação |
| --- | --- |
| `FORGE_API_TOKEN` | Mascarada |
| `FORGE_ORGANIZATION` | |
| `FORGE_SERVER_ID` | |
| `FORGE_REVIEW_DOMAIN` | O mesmo domínio usado em `url` |

O repositório vem do próprio pipeline, e o provedor é o GitLab por padrão.

:::warning[Atenção]
Deixe a opção **Protect variable** desligada. Variáveis protegidas não chegam aos pipelines de branches comuns, e o comando falha com `Forge API token not configured`.
:::

## Todo merge request, sem clique {/* #every-merge-request-without-a-click */}

Remova `when: manual` e `allow_failure` só do `review_app`. Para limitar a alguns branches, use a opção [`branch.patterns`](../reference/configuration.md#branches): para os demais, o `create` avisa e termina sem erro. Nesse caso, remova também a linha do `deploy`, que falha quando não há ambiente; o `create` já inicia o primeiro deploy, e o Forge publica a cada push.

## O endereço no merge request {/* #the-address-in-the-merge-request */}

O GitLab e o pacote encurtam o nome do branch quase do mesmo jeito. Eles diferem quando o nome tem dois símbolos seguidos: para `feat/_login`, o GitLab aponta para `feat--login` e o site é `feat-login`. Evite esses nomes, ou abra o endereço que o `create` mostra.
