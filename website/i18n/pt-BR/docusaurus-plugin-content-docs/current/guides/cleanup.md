---
title: Limpeza automática
description: Remova ambientes por webhook, pelo pipeline ou com uma varredura agendada de órfãos.
---

# Limpeza automática

Ambientes esquecidos ocupam disco, memória e conexões de banco. Há três formas de removê-los, e elas funcionam bem juntas: as duas primeiras agem na hora certa, e a última pega o que elas deixaram passar.

| Forma | Age quando | Precisa de |
| --- | --- | --- |
| [Webhook](#webhook) | O branch é apagado | Uma aplicação sempre no ar |
| [Pipeline](#pipeline) | O merge request ou pull request termina | Os jobs do pipeline |
| [Órfãos](#orphans) | Você agenda | Acesso de leitura ao repositório |

## Webhook

O pacote acrescenta a rota `POST /forge-test-branches/webhook` à sua aplicação. O GitLab ou o GitHub a chama quando um branch é apagado, e o ambiente é removido.

Precisa ser uma aplicação que esteja sempre no ar, como a de homologação ou a de produção, com o pacote instalado e as mesmas variáveis `FORGE_*`. Não pode ser o próprio ambiente de revisão.

Defina o segredo primeiro. Sem ele, toda chamada é recusada com o status 403:

```ini title=".env"
FORGE_WEBHOOK_SECRET=um-valor-longo-e-aleatorio
```

### GitLab

No projeto, abra **Settings > Webhooks** e acrescente:

- **URL:** `https://app.example.com/forge-test-branches/webhook`
- **Secret token:** o valor de `FORGE_WEBHOOK_SECRET`
- **Trigger:** somente **Push events**

### GitHub

No repositório, abra **Settings > Webhooks** e acrescente:

- **Payload URL:** `https://app.example.com/forge-test-branches/webhook`
- **Content type:** `application/json`
- **Secret:** o valor de `FORGE_WEBHOOK_SECRET`
- **Events:** somente **Branch or tag deletion**

### Confira {/* #check-it */}

Esta chamada imita o GitLab apagando um branch que não tem ambiente:

```bash
curl -X POST https://app.example.com/forge-test-branches/webhook \
  -H "X-Gitlab-Event: Push Hook" \
  -H "X-Gitlab-Token: um-valor-longo-e-aleatorio" \
  -H "Content-Type: application/json" \
  -d '{"ref": "refs/heads/webhook-check", "after": "0000000000000000000000000000000000000000"}'
```

`{"message":"Environment not found"}` indica que o webhook funciona. Para qualquer outra resposta, veja [Solução de problemas](../troubleshooting.md#webhook).

## Pipeline

O job que cria o ambiente pode ter um par que o destrói. Veja [GitLab CI](../ci/gitlab.md) e [GitHub Actions](../ci/github-actions.md).

## Órfãos {/* #orphans */}

Órfão é o ambiente cujo branch não existe mais no repositório remoto. Para vê-los:

```bash
php artisan forge-test-branches:list --orphans
```

```text
+---------------------+---------------------------------------+--------+---------+
| Branch              | Domain                                | Status | Site ID |
+---------------------+---------------------------------------+--------+---------+
| feat/deleted-branch | feat-deleted-branch.review.example.com | Orphan | 123457  |
+---------------------+---------------------------------------+--------+---------+
```

Acrescente `--destroy-orphans` para removê-los, depois de uma confirmação. Para fazer isso toda semana, sem a confirmação:

```php title="routes/console.php"
use Illuminate\Support\Facades\Schedule;

Schedule::command('forge-test-branches:list --destroy-orphans --force')->weekly();
```

Os branches são lidos com `git ls-remote`, de `gitlab.com`, `github.com` ou `bitbucket.org`; a máquina precisa do git e de acesso ao repositório. Quando a leitura falha, nada é destruído. Servidores de git próprios não são aceitos aqui.

:::note[Nota]
Todo site do servidor cujo endereço segue o padrão do domínio de revisão conta como ambiente. Não mantenha outros sites sob esse domínio base.
:::
