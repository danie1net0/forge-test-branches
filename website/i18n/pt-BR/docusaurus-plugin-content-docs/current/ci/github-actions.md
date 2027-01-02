---
title: GitHub Actions
description: Um workflow que cria o ambiente com o pull request e o remove no fim.
---

# GitHub Actions

```yaml title=".github/workflows/review.yml"
name: Review environment

on:
  pull_request:
    types: [opened, reopened, synchronize, closed]

concurrency:
  group: review-${{ github.head_ref }}

jobs:
  review:
    if: github.event.pull_request.head.repo.full_name == github.repository
    runs-on: ubuntu-latest
    env:
      BRANCH: ${{ github.head_ref }}
      FORGE_API_TOKEN: ${{ secrets.FORGE_API_TOKEN }}
      FORGE_ORGANIZATION: ${{ vars.FORGE_ORGANIZATION }}
      FORGE_SERVER_ID: ${{ vars.FORGE_SERVER_ID }}
      FORGE_REVIEW_DOMAIN: ${{ vars.FORGE_REVIEW_DOMAIN }}
      FORGE_GIT_PROVIDER: github
      FORGE_GIT_REPOSITORY: ${{ github.repository }}
    steps:
      - uses: actions/checkout@v6

      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'

      - run: composer install --no-interaction --prefer-dist

      - name: Create
        if: github.event.action != 'closed'
        run: php artisan forge-test-branches:create --branch="$BRANCH"

      - name: Destroy
        if: github.event.action == 'closed'
        run: php artisan forge-test-branches:destroy --branch="$BRANCH"
```

O `create` inicia o primeiro deploy. Dali em diante, o Forge publica a cada push, e por isso o workflow não tem uma etapa de deploy. Se você desligou o `quick_deploy`, acrescente uma depois do `create`:

```yaml
      - name: Deploy
        if: github.event.action != 'closed'
        run: php artisan forge-test-branches:deploy --branch="$BRANCH"
```

## Segredos e variáveis {/* #secrets-and-variables */}

Em **Settings > Secrets and variables > Actions**, cadastre `FORGE_API_TOKEN` como segredo. `FORGE_ORGANIZATION`, `FORGE_SERVER_ID` e `FORGE_REVIEW_DOMAIN` podem ser variáveis comuns.

`FORGE_GIT_PROVIDER: github` é obrigatório, porque o padrão é o GitLab.

## Dois detalhes que protegem você {/* #two-details-that-protect-you */}

- **O `if` do job** deixa de fora os pull requests de forks. Eles não recebem os segredos, e o branch deles não existe no seu repositório.
- **A variável `BRANCH`** mantém o nome do branch fora do script. Escrito direto no `run`, um nome com comandos de shell seria executado.
