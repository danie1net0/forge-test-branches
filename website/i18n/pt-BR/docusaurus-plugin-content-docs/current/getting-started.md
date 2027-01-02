---
title: Primeiros passos
description: Instale o pacote, conecte ao Forge e crie o primeiro ambiente de revisão.
---

# Primeiros passos

No fim desta página, um branch da sua aplicação estará no ar em um endereço próprio.

## 1. Prepare o Forge {/* #1-prepare-forge */}

Você precisa de quatro valores. A página [Configuração do Forge](./forge-setup.md) mostra de onde vem cada um:

- um token da API, com os escopos certos
- o slug da organização
- o ID do servidor
- um domínio base, como `review.example.com`, com um registro DNS curinga que aponte para o servidor

## 2. Instale o pacote {/* #2-install-the-package */}

```bash
composer require ddr/forge-test-branches
php artisan forge-test-branches:install
```

:::note[Nota]
Instale como dependência comum, sem `--dev`. O script de deploy roda `composer install --no-dev` e depois chama um comando do pacote no servidor.
:::

O instalador publica o `config/forge-test-branches.php`, pede os valores acima e os grava no seu `.env`. Se você usa GitLab, ele também pode [acrescentar os jobs](./ci/gitlab.md) ao `.gitlab-ci.yml`.

Para configurar à mão, publique o arquivo com `php artisan vendor:publish --tag=forge-test-branches-config` e preencha o `.env`:

```ini title=".env"
FORGE_API_TOKEN=seu-token-do-forge
FORGE_ORGANIZATION=sua-organizacao
FORGE_SERVER_ID=123456
FORGE_REVIEW_DOMAIN=review.example.com
FORGE_GIT_PROVIDER=gitlab
FORGE_GIT_REPOSITORY=usuario/repositorio
FORGE_WEBHOOK_SECRET=um-valor-longo-e-aleatorio
```

## 3. Confira a conexão {/* #3-check-the-connection */}

```bash
php artisan forge-test-branches:test-connection
```

O comando lista os sites, os bancos e os usuários de banco do servidor. Quando algo falha, ele mostra as causas prováveis daquele erro.

## 4. Crie o ambiente {/* #4-create-the-environment */}

O branch precisa estar no repositório remoto, porque é de lá que o Forge o clona.

```bash
git push origin feat/new-checkout
php artisan forge-test-branches:create --branch=feat/new-checkout
```

```text
Creating environment for branch: feat/new-checkout
Environment created successfully!
URL: https://feat-new-checkout.review.example.com
```

O comando espera cada recurso ficar pronto, então pode levar alguns minutos. O primeiro deploy começa no fim: se o endereço responder com erro logo depois da criação, acompanhe o deploy no Forge.

## 5. Remova {/* #5-remove-it */}

```bash
php artisan forge-test-branches:destroy --branch=feat/new-checkout
```

## O que fazer depois {/* #what-to-do-next */}

- Rode pelo pipeline, no [GitLab CI](./ci/gitlab.md) ou no [GitHub Actions](./ci/github-actions.md).
- Defina as [variáveis de cada ambiente](./guides/environment-variables.md).
- Ative a [limpeza automática](./guides/cleanup.md).
