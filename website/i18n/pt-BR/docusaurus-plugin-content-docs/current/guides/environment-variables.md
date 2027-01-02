---
title: Variáveis de ambiente
description: Defina as variáveis de cada ambiente de revisão, com valores tirados do branch ou do pipeline.
---

# Variáveis de ambiente

Ao criar o ambiente, o pacote lê o `.env` que o Forge gerou para o site, altera só as variáveis necessárias e grava de volta. Comentários, linhas em branco e as outras variáveis ficam como estão.

## O que é sempre definido {/* #what-is-always-set */}

| Variável | Valor |
| --- | --- |
| `APP_ENV` | `staging` |
| `APP_DEBUG` | `true` |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Credenciais do banco novo |

## As suas variáveis {/* #your-own-variables */}

Liste em `env_variables`. Elas são aplicadas por último, então também substituem as de cima:

```php title="config/forge-test-branches.php"
'env_variables' => [
    'APP_URL' => 'https://{slug}.review.example.com',
    'APP_DEBUG' => 'false',
    'CACHE_PREFIX' => '{slug}_cache',
    'PAYMENT_KEY' => '{env:PAYMENT_SANDBOX_KEY}',
],
```

| Marcador | Substituído por |
| --- | --- |
| `{slug}` | O branch como aparece no domínio: `feat/login` vira `feat-login` |
| `{env:NOME}` | A variável `NOME` do processo que roda o comando, como uma variável do pipeline |

Uma variável que não existe vira um valor vazio, sem erro.

:::warning[Atenção]
Nunca escreva um segredo neste arquivo, que vai para o repositório. Guarde-o como variável do pipeline e use `{env:NOME}`.
:::

## Valores com caracteres especiais {/* #values-with-special-characters */}

Escreva o valor como ele é, sem aspas a mais. Espaços, `#`, `$` e aspas são tratados pelo pacote, e uma quebra de linha vira um espaço.

## Alterar depois {/* #changing-them-later */}

As variáveis são gravadas na criação do ambiente. Um deploy não as grava de novo. Para aplicar uma mudança em um ambiente que já existe, edite o `.env` dele no Forge, ou destrua o ambiente e crie outro.
